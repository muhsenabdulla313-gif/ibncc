<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Services\ImageResizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        $query = Brand::with([
            'categories:id,name,parent_id,path',
            'categories.parent:id,name,parent_id',
        ])
            ->withCount('products')
            ->orderBy('name');

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category_id')) {
            $cat = Category::find((int) $request->category_id);
            if ($cat) {
                $branchIds = $cat->descendantIds(false);
                $query->whereHas('categories', fn ($cq) => $cq->whereIn('categories.id', $branchIds));
            }
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $brands = $query->paginate(15)->withQueryString();
        $categories = Category::with('parent.parent')->orderBy('path')->orderBy('name')->get();

        return view('admin.brands.index', compact('brands', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateBrand($request);

        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['name']);
        $logoPath = $this->handleLogoUpload($request);

        $brand = DB::transaction(function () use ($validated, $slug, $logoPath, $request) {
            $brand = Brand::create([
                'name'        => trim($validated['name']),
                'slug'        => $slug,
                'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
                'logo'        => $logoPath,
                'is_active'   => $request->boolean('is_active', true),
            ]);

            $brand->categories()->sync($validated['categories']);

            return $brand;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => 'Brand created and assigned to selected categories.',
                'brand'   => [
                    'id'   => $brand->id,
                    'name' => $brand->name,
                    'slug' => $brand->slug,
                ],
            ], 201);
        }

        return back()->with('success', 'Brand created and assigned to selected categories.');
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $this->validateBrand($request, $brand->id);

        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['name'], $brand->id);
        $logoPath = $brand->logo;

        if ($request->boolean('remove_logo') && !$request->hasFile('logo')) {
            $this->deleteLogo($brand->logo);
            $logoPath = null;
        } elseif ($request->hasFile('logo')) {
            $newLogo = $this->handleLogoUpload($request);
            $this->deleteLogo($brand->logo);
            $logoPath = $newLogo;
        }

        DB::transaction(function () use ($brand, $validated, $slug, $logoPath, $request) {
            $brand->update([
                'name'        => trim($validated['name']),
                'slug'        => $slug,
                'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
                'logo'        => $logoPath,
                'is_active'   => $request->boolean('is_active'),
            ]);

            $brand->categories()->sync($validated['categories']);
        });

        return back()->with('success', 'Brand updated successfully.');
    }

    public function toggleStatus(Brand $brand)
    {
        $brand->update(['is_active' => !$brand->is_active]);

        return back()->with(
            'success',
            'Brand "' . $brand->name . '" is now ' . ($brand->is_active ? 'Active' : 'Inactive') . '.'
        );
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->withTrashed()->exists()) {
            return back()->withErrors([
                'brand' => 'Cannot delete "' . $brand->name . '" because products are assigned to it. Deactivate it instead.',
            ]);
        }

        $logo = $brand->logo;

        DB::transaction(function () use ($brand) {
            $brand->categories()->detach();
            $brand->delete();
        });

        $this->deleteLogo($logo);

        return back()->with('success', 'Brand deleted successfully.');
    }

    /**
     * AJAX lookup: active brands eligible for the given category branch.
     */
    public function byCategory(Category $category)
    {
        $brands = Brand::query()
            ->active()
            ->forCategoryBranch($category)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'category_id' => $category->id,
            'brands'      => $brands,
        ]);
    }

    private function validateBrand(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name'         => ['required', 'string', 'max:255', Rule::unique('brands', 'name')->ignore($ignoreId)],
            'slug'         => ['nullable', 'string', 'max:255'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'logo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'categories'   => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'is_active'    => ['nullable', 'boolean'],
        ], [
            'categories.required' => 'Please assign at least one category to the brand.',
            'categories.min'      => 'Please assign at least one category to the brand.',
        ]);
    }

    private function uniqueSlug(?string $slugInput, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug(filled($slugInput) ? $slugInput : $name) ?: Str::lower(Str::random(6));
        $slug = $base;
        $i = 1;

        while (Brand::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function handleLogoUpload(Request $request): ?string
    {
        if (!$request->hasFile('logo')) {
            return null;
        }

        $abs = public_path('uploads/brands');
        File::ensureDirectoryExists($abs);
        $name = Str::lower(Str::random(14));
        $ext = ImageResizer::save($request->file('logo')->getRealPath(), $abs . DIRECTORY_SEPARATOR . $name, 500);

        return "uploads/brands/{$name}.{$ext}";
    }

    private function deleteLogo(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            File::delete(public_path($path));
        }
    }
}

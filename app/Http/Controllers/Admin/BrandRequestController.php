<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = BrandRequest::with([
            'seller:id,name,email',
            'category.parent.parent',
            'approvedBrand:id,name,slug',
            'reviewer:id,name',
        ])->latest('id');

        if ($request->filled('status') && in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($sub) use ($term) {
                $sub->where('brand_name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('seller', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$term}%"));
            });
        }

        $requests = $query->paginate(15)->withQueryString();

        $counts = [
            'all'      => BrandRequest::count(),
            'pending'  => BrandRequest::pending()->count(),
            'approved' => BrandRequest::approved()->count(),
            'rejected' => BrandRequest::rejected()->count(),
        ];

        return view('admin.brand-requests.index', compact('requests', 'counts'));
    }

    public function approve(Request $request, BrandRequest $brandRequest)
    {
        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $approvedBrand = DB::transaction(function () use ($brandRequest, $validated) {
                $locked = BrandRequest::whereKey($brandRequest->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw new \RuntimeException('This brand request has already been ' . $locked->status . '.');
                }

                $name = trim($locked->brand_name);
                $slug = Str::slug($name) ?: Str::lower(Str::random(6));

                // Reuse existing brand if name or slug already exists
                $brand = Brand::where('slug', $slug)
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->first();

                if ($brand) {
                    $updates = [];
                    if (!$brand->is_active) {
                        $updates['is_active'] = true;
                    }
                    if (!$brand->logo && $locked->logo) {
                        $updates['logo'] = $locked->logo;
                    }
                    if (!$brand->description && $locked->description) {
                        $updates['description'] = $locked->description;
                    }
                    if (!empty($updates)) {
                        $brand->update($updates);
                    }
                } else {
                    $uniqueSlug = $slug;
                    $i = 1;
                    while (Brand::where('slug', $uniqueSlug)->exists()) {
                        $uniqueSlug = $slug . '-' . $i++;
                    }

                    $brand = Brand::create([
                        'name'        => $name,
                        'slug'        => $uniqueSlug,
                        'logo'        => $locked->logo,
                        'description' => $locked->description,
                        'is_active'   => true,
                    ]);
                }

                // Assign requested category without dropping existing category assignments
                $brand->categories()->syncWithoutDetaching([$locked->category_id]);

                $locked->update([
                    'status'            => 'approved',
                    'approved_brand_id' => $brand->id,
                    'admin_notes'       => filled($validated['admin_notes'] ?? null) ? trim($validated['admin_notes']) : $locked->admin_notes,
                    'reviewed_by'       => auth('admin')->id(),
                    'reviewed_at'       => now(),
                ]);

                return $brand;
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['request' => $e->getMessage()]);
        }

        return back()->with(
            'success',
            'Approved "' . $approvedBrand->name . '" and assigned it to ' . ($brandRequest->category?->full_path ?? 'the requested category') . '.'
        );
    }

    public function reject(Request $request, BrandRequest $brandRequest)
    {
        $validated = $request->validate([
            'admin_notes' => 'required|string|min:3|max:1000',
        ], [
            'admin_notes.required' => 'Please provide a reason for rejecting this brand request.',
        ]);

        if ($brandRequest->status !== 'pending') {
            return back()->withErrors(['request' => 'This brand request has already been ' . $brandRequest->status . '.']);
        }

        $brandRequest->update([
            'status'      => 'rejected',
            'admin_notes' => trim($validated['admin_notes']),
            'reviewed_by' => auth('admin')->id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Brand request "' . $brandRequest->brand_name . '" has been rejected.');
    }
}

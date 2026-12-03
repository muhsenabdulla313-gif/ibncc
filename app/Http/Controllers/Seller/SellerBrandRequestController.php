<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandRequest;
use App\Models\Category;
use App\Services\ImageResizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SellerBrandRequestController extends Controller
{
    /**
     * List the authenticated seller's brand requests.
     */
    public function index()
    {
        $requests = BrandRequest::where('seller_id', auth()->id())
            ->with([
                'category:id,name,parent_id',
                'category.parent:id,name,parent_id',
                'category.parent.parent:id,name',
                'approvedBrand:id,name',
            ])
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id'             => $r->id,
                'brand_name'     => $r->brand_name,
                'category_name'  => $this->categoryPath($r->category),
                'status'         => $r->status,
                'admin_notes'    => $r->admin_notes,
                'approved_brand' => $r->approvedBrand?->name,
                'created_at'     => $r->created_at?->format('M d, Y'),
            ]);

        return response()->json($requests);
    }

    /**
     * Submit a new brand request.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'brand_name'  => 'required|string|max:120',
            'category_id' => 'required|integer|exists:categories,id',
            'description' => 'nullable|string|max:2000',
            'logo'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $sellerId = auth()->id();

        // Prevent duplicate pending requests for same brand+category
        $duplicate = BrandRequest::where('seller_id', $sellerId)
            ->where('status', 'pending')
            ->whereRaw('LOWER(brand_name) = ?', [mb_strtolower(trim($data['brand_name']))])
            ->where('category_id', $data['category_id'])
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'You already have a pending request for this brand and category.',
                'errors'  => ['brand_name' => ['A pending request for this brand already exists.']],
            ], 422);
        }

        // Also check if the brand already exists and is valid for this category
        $existingBrand = Brand::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['brand_name']))])->first();
        if ($existingBrand) {
            $cat = Category::find($data['category_id']);
            if ($cat && Brand::isValidForCategory($existingBrand->id, $cat->id)) {
                return response()->json([
                    'message' => 'This brand already exists and is available for the selected category.',
                    'errors'  => ['brand_name' => ['Brand already exists in this category.']],
                ], 422);
            }
        }

        // Handle logo upload
        $logoPath = null;
        if ($request->hasFile('logo')) {
            $abs = public_path('uploads/brand-requests');
            File::ensureDirectoryExists($abs);
            $name = Str::lower(Str::random(14));
            if (class_exists(\App\Services\ImageResizer::class)) {
                $ext = ImageResizer::save($request->file('logo')->getRealPath(), $abs . DIRECTORY_SEPARATOR . $name, 400);
            } else {
                $ext = $request->file('logo')->extension();
                $request->file('logo')->move($abs, $name . '.' . $ext);
            }
            $logoPath = "uploads/brand-requests/{$name}.{$ext}";
        }

        BrandRequest::create([
            'seller_id'   => $sellerId,
            'brand_name'  => trim($data['brand_name']),
            'category_id' => $data['category_id'],
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
            'logo'        => $logoPath,
            'status'      => 'pending',
        ]);

        return response()->json(['message' => 'Brand request submitted. Admin will review it shortly.'], 201);
    }

    /** Build a readable category path from loaded relationships. */
    private function categoryPath(?Category $cat): string
    {
        if (!$cat) return '—';
        $parts = [$cat->name];
        $parent = $cat->parent ?? null;
        while ($parent) {
            array_unshift($parts, $parent->name);
            $parent = $parent->parent ?? null;
        }
        return implode(' › ', $parts);
    }
}

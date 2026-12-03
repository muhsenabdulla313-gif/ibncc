<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Stores product images in public/uploads/products (cPanel friendly, no storage:link). Plain GD, no extra package. */
class ProductImageService
{
    public function store(
        Product $product,
        UploadedFile $file,
        int $sort,
        ?int $attributeOptionId = null,
        ?int $variantId = null,
        bool $isPrimary = false
    ): ProductImage {
        $dir = public_path('uploads/products');
        File::ensureDirectoryExists($dir);

        $base = $product->id . '-' . Str::lower(Str::random(12));
        $ext  = ImageResizer::save($file->getRealPath(), $dir . DIRECTORY_SEPARATOR . $base, 1400);
        $name = $base . '.' . $ext;

        return $product->images()->create([
            'variant_id'          => $variantId,
            'attribute_option_id' => $attributeOptionId,
            'path'                => 'uploads/products/' . $name,
            'alt'                 => $product->title,
            'sort_order'          => $sort,
            'is_primary'          => $isPrimary,
        ]);
    }

    public function delete(ProductImage $image): void
    {
        $path = $image->path;
        $image->delete();

        if ($path && str_starts_with($path, 'uploads/products/')) {
            $stillReferenced = ProductImage::where('path', $path)->exists();
            if (!$stillReferenced) {
                File::delete(public_path($path));
            }
        }
    }

    /**
     * Ensure at least one image in the given scope (general, color option, or variant) is marked primary.
     */
    public function ensurePrimary(Product $product, ?int $attributeOptionId = null, ?int $variantId = null): void
    {
        $query = ProductImage::where('product_id', $product->id);

        if (!is_null($attributeOptionId)) {
            $query->where('attribute_option_id', $attributeOptionId);
        } elseif (!is_null($variantId)) {
            $query->where('variant_id', $variantId);
        } else {
            $query->whereNull('attribute_option_id')->whereNull('variant_id');
        }

        $images = $query->orderBy('sort_order')->orderBy('id')->get();
        if ($images->isEmpty()) {
            return;
        }

        if (!$images->contains('is_primary', true)) {
            $images->first()->update(['is_primary' => true]);
        }
    }
}

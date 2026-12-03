<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $fillable = ['name', 'slug', 'logo', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'brand_category')->withTimestamps();
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function brandRequests()
    {
        return $this->hasMany(BrandRequest::class, 'approved_brand_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope brands assigned to the given category or its ancestors/descendants.
     */
    public function scopeForCategoryBranch($query, Category $category)
    {
        $branchIds = $category->branchIds();

        return $query->whereHas('categories', function ($cq) use ($branchIds) {
            $cq->whereIn('categories.id', $branchIds);
        });
    }

    /**
     * Validate that a brand is active and assigned to the given category branch.
     */
    public static function isValidForCategory(?int $brandId, ?int $categoryId): bool
    {
        if (!$brandId) {
            return true;
        }

        $query = static::query()->where('id', $brandId)->active();

        if ($categoryId) {
            $category = Category::find($categoryId);
            if (!$category) {
                return false;
            }
            $query->forCategoryBranch($category);
        }

        return $query->exists();
    }
}

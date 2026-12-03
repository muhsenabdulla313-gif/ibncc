<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    public const DEFAULT_ICON = 'fa-solid fa-layer-group';
    public const ICON_REGEX = '/^(fa-solid|fa-regular|fa-brands)\s+fa-[a-z0-9-]+$/';
    protected $fillable = [
        'parent_id', 'name', 'slug', 'path', 'depth', 'description', 'image',
        'meta_title', 'meta_description', 'sort_order', 'is_active', 'is_trading', 'icon',
    ];

    protected function casts(): array
    {
        return [
            'depth'      => 'integer',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
            'is_trading' => 'boolean',
        ];
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function getFullPathAttribute(): string
    {
        $parts = [];
        for ($n = $this; $n; $n = $n->parent) {
            array_unshift($parts, $n->name);
        }
        return implode(' > ', $parts);
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class, 'brand_category')->withTimestamps();
    }

    public function brandRequests()
    {
        return $this->hasMany(BrandRequest::class);
    }

    /**
     * Return this category ID plus all ancestor category IDs.
     */
    public function ancestorIds(): array
    {
        $ids = [(int) $this->id];

        if ($this->path) {
            $pathIds = array_filter(explode('/', trim($this->path, '/')));
            return array_values(array_unique(array_merge($ids, array_map('intval', $pathIds))));
        }

        $parent = $this->parent;
        while ($parent) {
            $ids[] = (int) $parent->id;
            $parent = $parent->parent;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Return this category ID plus all descendant category IDs.
     */
    public function descendantIds(bool $onlyActive = true): array
    {
        if ($this->path) {
            $q = static::query();
            if ($onlyActive) {
                $q->where('is_active', true);
            }
            return $q->where(function ($sub) {
                $sub->where('id', $this->id)
                    ->orWhere('path', 'like', rtrim($this->path, '/') . '/%');
            })->pluck('id')->map(fn ($i) => (int) $i)->all();
        }

        $ids = [(int) $this->id];
        $childQ = static::where('parent_id', $this->id);
        if ($onlyActive) {
            $childQ->where('is_active', true);
        }
        foreach ($childQ->get() as $child) {
            $ids = array_merge($ids, $child->descendantIds($onlyActive));
        }

        return array_values(array_unique($ids));
    }

    /**
     * Return this category ID along with its ancestors and descendants (excludes siblings).
     */
    public function branchIds(bool $onlyActive = true): array
    {
        return array_values(array_unique(array_merge(
            $this->ancestorIds(),
            $this->descendantIds($onlyActive)
        )));
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'category_attributes')
            ->withPivot(['is_required', 'is_filterable', 'is_variant_axis', 'applies_to', 'sort_order'])
            ->withTimestamps()
            ->orderBy('category_attributes.sort_order');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopeRoots($q)
    {
        return $q->whereNull('parent_id');
    }

    public function scopeTrading($q)
    {
        return $q->where('is_trading', true);
    }

    /**
     * Load the 3-level active category hierarchy for the Trading navbar & mega-menu.
     */
    public static function navbarTree()
    {
        return static::whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => function ($query) {
                $query->where('is_active', true)
                    ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
                    ->orderBy('sort_order')
                    ->orderBy('name');
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Normalize and validate a Font Awesome 6 icon class string.
     */
    public static function sanitizeIcon(?string $icon): ?string
    {
        $icon = trim((string) $icon);
        if ($icon === '') {
            return null;
        }
        // Collapse multiple spaces and normalize legacy/short prefixes
        $icon = preg_replace('/\s+/', ' ', $icon);
        if (preg_match('/^fa-[a-z0-9-]+$/i', $icon)) {
            $icon = 'fa-solid ' . strtolower($icon);
        } elseif (preg_match('/^(fas|far|fab)\s+(fa-[a-z0-9-]+)$/i', $icon, $m)) {
            $map = ['fas' => 'fa-solid', 'far' => 'fa-regular', 'fab' => 'fa-brands'];
            $icon = $map[strtolower($m[1])] . ' ' . strtolower($m[2]);
        } else {
            $icon = strtolower($icon);
        }

        return preg_match(self::ICON_REGEX, $icon) ? $icon : null;
    }

    /**
     * Return a safe Font Awesome 6 class for rendering, falling back to DEFAULT_ICON.
     */
    public function resolvedIcon(string $fallback = self::DEFAULT_ICON): string
    {
        return static::sanitizeIcon($this->icon) ?? $fallback;
    }

    /**
     * Resolve category image URL safely (local upload, storage, external URL, or fallback).
     */
    public function resolvedImage(?string $fallbackUrl = null): string
    {
        $img = trim((string) ($this->image ?? ''));
        if ($img !== '') {
            if (Str::startsWith($img, ['http://', 'https://', '//'])) {
                return $img;
            }
            $clean = ltrim($img, '/\\');
            if (file_exists(public_path($clean))) {
                return asset($clean);
            }
            if (file_exists(public_path('storage/' . $clean))) {
                return asset('storage/' . $clean);
            }
        }
        return $fallbackUrl ?? asset('assets/images/no-image.avif');
    }
}

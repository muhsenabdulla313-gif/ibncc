<?php

namespace App\Services;

use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductPriceTier;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminProductFormService
{
    public function __construct(protected SellerProductService $sellerService)
    {
    }

    /**
     * Return category-specific non-variant attributes and variant axes,
     * optionally pre-populated with saved values for an existing product.
     */
    public function categoryAttributesPayload(?Category $category, ?string $saleType = null, ?Product $product = null): array
    {
        if (!$category) {
            return ['details' => [], 'axes' => []];
        }

        $category->loadMissing('parent.parent');
        $defs = $this->sellerService->attributesFor($category, $saleType);

        $savedValues = collect();
        if ($product) {
            $product->loadMissing('attributeValues');
            $savedValues = $product->attributeValues->groupBy('attribute_id');
        }

        $details = $defs->where('is_variant_axis', false)->values()->map(function ($d) use ($savedValues) {
            $group = $savedValues->get($d['id'], collect());
            $value = '';
            if ($d['input_type'] === 'multiselect') {
                $value = $group->pluck('attribute_option_id')->filter()->map(fn ($id) => (int) $id)->values()->all();
            } else {
                $first = $group->first();
                if ($first) {
                    $value = match ($d['input_type']) {
                        'select', 'color' => (string) ($first->attribute_option_id ?? ''),
                        'boolean'         => is_null($first->value_bool) ? '' : ($first->value_bool ? '1' : '0'),
                        'number'          => is_null($first->value_number) ? '' : rtrim(rtrim((string) $first->value_number, '0'), '.'),
                        'date'            => $first->value_date?->format('Y-m-d') ?? '',
                        default           => (string) ($first->value_text ?? ''),
                    };
                }
            }

            return $d + ['value' => $value];
        })->all();

        $axes = $defs->where('is_variant_axis', true)->values()->all();

        return [
            'details' => $details,
            'axes'    => $axes,
        ];
    }

    /**
     * Create a new colour option inside the existing Colour attribute table.
     */
    public function createQuickColor(string $label, ?string $hex = null): AttributeOption
    {
        $cleanLabel = preg_replace('/\s+/', ' ', trim($label));
        $slugValue  = Str::slug($cleanLabel, '_');

        $colorAttr = Attribute::where('input_type', 'color')
            ->orWhereRaw('LOWER(name) = ?', ['color'])
            ->first();

        if (!$colorAttr) {
            $colorAttr = Attribute::create([
                'name'            => 'Color',
                'slug'            => 'color',
                'input_type'      => 'color',
                'is_filterable'   => true,
                'is_variant_axis' => true,
                'is_visible'      => true,
                'sort_order'      => 1,
            ]);
        }

        $duplicate = AttributeOption::where('attribute_id', $colorAttr->id)
            ->where(function ($q) use ($cleanLabel, $slugValue) {
                $q->whereRaw('LOWER(label) = ?', [mb_strtolower($cleanLabel)])
                  ->orWhere('value', $slugValue);
            })
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'label' => 'This colour already exists.',
            ]);
        }

        $cleanHex = $hex ? trim($hex) : null;
        if ($cleanHex === '') {
            $cleanHex = null;
        }

        $maxSort = (int) AttributeOption::where('attribute_id', $colorAttr->id)->max('sort_order');

        return AttributeOption::create([
            'attribute_id' => $colorAttr->id,
            'label'        => Str::limit($cleanLabel, 255, ''),
            'value'        => Str::limit($slugValue ?: Str::random(6), 100, ''),
            'color_hex'    => $cleanHex,
            'sort_order'   => $maxSort + 1,
        ]);
    }

    /**
     * Create a new option for any selectable/variant attribute (e.g. Size, Material) without leaving the product form.
     */
    public function createQuickOption(?int $attributeId, ?string $attributeName, string $label, ?string $hex = null): AttributeOption
    {
        $cleanLabel = preg_replace('/\s+/', ' ', trim($label));
        $slugValue  = Str::slug($cleanLabel, '_');

        $attribute = null;
        if ($attributeId) {
            $attribute = Attribute::find($attributeId);
        }
        if (!$attribute && $attributeName) {
            $needle = mb_strtolower(trim($attributeName));
            $attribute = Attribute::whereRaw('LOWER(name) = ?', [$needle])
                ->orWhereRaw('LOWER(slug) = ?', [Str::slug($needle)])
                ->first();

            if (!$attribute && $needle === 'size') {
                $attribute = Attribute::create([
                    'name'            => 'Size',
                    'slug'            => 'size',
                    'input_type'      => 'select',
                    'is_filterable'   => true,
                    'is_variant_axis' => true,
                    'is_visible'      => true,
                    'sort_order'      => 2,
                ]);
            }
        }

        if (!$attribute) {
            throw ValidationException::withMessages([
                'attribute_id' => 'Target attribute could not be found.',
            ]);
        }

        $duplicate = AttributeOption::where('attribute_id', $attribute->id)
            ->where(function ($q) use ($cleanLabel, $slugValue) {
                $q->whereRaw('LOWER(label) = ?', [mb_strtolower($cleanLabel)])
                  ->orWhere('value', $slugValue);
            })
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'label' => "This {$attribute->name} option already exists.",
            ]);
        }

        $cleanHex = $hex ? trim($hex) : null;
        if ($cleanHex === '') {
            $cleanHex = null;
        }

        $maxSort = (int) AttributeOption::where('attribute_id', $attribute->id)->max('sort_order');

        return AttributeOption::create([
            'attribute_id' => $attribute->id,
            'label'        => Str::limit($cleanLabel, 255, ''),
            'value'        => Str::limit($slugValue ?: Str::random(6), 100, ''),
            'color_hex'    => $cleanHex,
            'sort_order'   => $maxSort + 1,
        ]);
    }

    /**
     * Validate wholesale price tiers have no overlapping ranges and only the final tier has empty max_qty.
     */
    public function validateTiersNoOverlap(array $tiersData, string $fieldKey = 'tiers'): void
    {
        $clean = [];
        foreach ($tiersData as $row) {
            if (!is_array($row)) {
                continue;
            }
            $min = isset($row['min_qty']) && $row['min_qty'] !== '' ? (float) $row['min_qty'] : null;
            $max = isset($row['max_qty']) && $row['max_qty'] !== '' ? (float) $row['max_qty'] : null;
            $prc = isset($row['price']) && $row['price'] !== '' ? (float) $row['price'] : null;

            if ($min === null && $max === null && $prc === null) {
                continue;
            }
            if ($min === null || $prc === null) {
                throw ValidationException::withMessages([
                    $fieldKey => 'Each wholesale tier must include both Min Qty and Price.',
                ]);
            }
            if ($max !== null && $max < $min) {
                throw ValidationException::withMessages([
                    $fieldKey => "Tier Max Qty ({$max}) cannot be less than Min Qty ({$min}).",
                ]);
            }
            $clean[] = ['min' => $min, 'max' => $max, 'price' => $prc];
        }

        if (count($clean) <= 1) {
            return;
        }

        usort($clean, fn ($a, $b) => $a['min'] <=> $b['min']);

        for ($i = 0; $i < count($clean) - 1; $i++) {
            $cur = $clean[$i];
            $next = $clean[$i + 1];

            if ($cur['max'] === null) {
                throw ValidationException::withMessages([
                    $fieldKey => 'Only the final wholesale tier can leave Max Qty blank (open-ended).',
                ]);
            }
            if ($cur['min'] === $next['min'] || $cur['max'] >= $next['min']) {
                throw ValidationException::withMessages([
                    $fieldKey => "Wholesale tier quantities overlap ({$cur['min']}-{$cur['max']} and {$next['min']}-" . ($next['max'] ?? '∞') . ').',
                ]);
            }
        }
    }

    /**
     * Sync wholesale tiers for either common mode (variant_id = NULL) or a specific variant.
     */
    public function syncWholesaleTiers(Product $product, ?int $variantId, array $tiersData, bool $clearOppositeScope = true): void
    {
        if ($clearOppositeScope) {
            if (is_null($variantId)) {
                ProductPriceTier::where('product_id', $product->id)
                    ->where('price_type', 'wholesale')
                    ->whereNotNull('variant_id')
                    ->delete();
            } else {
                ProductPriceTier::where('product_id', $product->id)
                    ->where('price_type', 'wholesale')
                    ->whereNull('variant_id')
                    ->delete();
            }
        }

        $submittedIds = [];
        foreach ($tiersData as $row) {
            if (!empty($row['id']) && isset($row['min_qty'], $row['price']) && $row['min_qty'] !== '' && $row['price'] !== '') {
                $submittedIds[] = (int) $row['id'];
            }
        }

        $deleteQuery = ProductPriceTier::where('product_id', $product->id)
            ->where('price_type', 'wholesale');

        if (is_null($variantId)) {
            $deleteQuery->whereNull('variant_id');
        } else {
            $deleteQuery->where('variant_id', $variantId);
        }

        if (!empty($submittedIds)) {
            $deleteQuery->whereNotIn('id', $submittedIds);
        }
        $deleteQuery->delete();

        foreach ($tiersData as $row) {
            $minQty = isset($row['min_qty']) && $row['min_qty'] !== '' ? (float) $row['min_qty'] : null;
            $price  = isset($row['price']) && $row['price'] !== '' ? (float) $row['price'] : null;
            $maxQty = isset($row['max_qty']) && $row['max_qty'] !== '' ? (float) $row['max_qty'] : null;

            if ($minQty === null || $price === null) {
                continue;
            }

            if (!empty($row['id'])) {
                $tier = ProductPriceTier::where('id', $row['id'])
                    ->where('product_id', $product->id)
                    ->first();
                if ($tier) {
                    $tier->update([
                        'variant_id' => $variantId,
                        'price_type' => 'wholesale',
                        'min_qty'    => $minQty,
                        'max_qty'    => $maxQty,
                        'price'      => $price,
                    ]);
                    continue;
                }
            }

            ProductPriceTier::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'price_type' => 'wholesale',
                    'min_qty'    => $minQty,
                ],
                [
                    'max_qty' => $maxQty,
                    'price'   => $price,
                ]
            );
        }
    }

    /**
     * Save category-specific non-variant attribute values into product_attribute_values.
     */
    public function saveCategoryDetails(Product $product, array $detailsInput): void
    {
        if (!$product->category_id) {
            return;
        }

        $category = Category::with('parent.parent')->find($product->category_id);
        if (!$category) {
            return;
        }

        $defs = $this->sellerService->attributesFor($category, $product->sale_type)
            ->where('is_variant_axis', false)
            ->keyBy('id');

        ProductAttributeValue::where('product_id', $product->id)
            ->whereIn('attribute_id', $defs->keys()->all())
            ->delete();

        foreach ($defs as $attrId => $def) {
            $raw = $detailsInput[$attrId] ?? null;
            if ($raw === null || $raw === '' || $raw === []) {
                continue;
            }

            if ($def['input_type'] === 'multiselect') {
                foreach ((array) $raw as $optId) {
                    if ((int) $optId > 0) {
                        ProductAttributeValue::create([
                            'product_id'          => $product->id,
                            'attribute_id'        => $attrId,
                            'attribute_option_id' => (int) $optId,
                        ]);
                    }
                }
                continue;
            }

            $payload = [
                'product_id'   => $product->id,
                'attribute_id' => $attrId,
            ];

            match ($def['input_type']) {
                'select', 'color' => $payload['attribute_option_id'] = (int) $raw,
                'boolean'         => $payload['value_bool'] = (bool) (int) $raw,
                'number'          => $payload['value_number'] = (float) $raw,
                'date'            => $payload['value_date'] = $raw,
                default           => $payload['value_text'] = Str::limit(trim((string) $raw), 500, ''),
            };

            ProductAttributeValue::create($payload);
        }
    }

    /**
     * Keep product listing summary columns (min_price, max_price, in_stock) in sync with active variants.
     */
    public function syncListingSummary(Product $product): void
    {
        if (!Schema::hasColumn('products', 'min_price')) {
            return;
        }

        $active = $product->variants()->where('is_active', true)->get(['price', 'stock', 'reserved_stock']);
        if ($active->isEmpty()) {
            return;
        }

        $minPrice = $active->min('price');
        $maxPrice = $active->max('price');
        $inStock  = $product->track_stock
            ? $active->contains(fn ($v) => ((float) $v->stock - (float) ($v->reserved_stock ?? 0)) > 0)
            : true;

        $product->update([
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'in_stock'  => $inStock,
        ]);
    }
}

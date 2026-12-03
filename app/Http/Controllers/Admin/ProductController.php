<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPriceTier;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use App\Models\VariantAttributeValue;
use App\Services\AdminProductFormService;
use App\Services\ProductImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(
        protected ProductImageService $imageService,
        protected AdminProductFormService $formService
    ) {
    }
    public function index(Request $request)
    {
        $query = Product::with(['category.parent', 'brand', 'unit', 'defaultVariant', 'variants', 'images', 'seller']);

        // Filter by sale_type
        if ($request->filled('type') && $request->type !== 'all') {
            if ($request->type === 'wholesale') {
                $query->whereIn('sale_type', ['wholesale', 'both']);
            } elseif ($request->type === 'retail') {
                $query->whereIn('sale_type', ['retail', 'both']);
            } else {
                $query->where('sale_type', $request->type);
            }
        }

        // Filter by status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by category (including subcategories)
        if ($request->filled('category_id')) {
            $selectedCat = Category::find((int) $request->category_id);
            if ($selectedCat) {
                $query->whereIn('category_id', $selectedCat->descendantIds(false));
            } else {
                $query->where('category_id', (int) $request->category_id);
            }
        }

        // Filter by brand
        if ($request->filled('brand_id')) {
            $query->where('brand_id', (int) $request->brand_id);
        }

        // Filter by seller
        if ($request->filled('seller_id')) {
            $query->where('user_id', (int) $request->seller_id);
        }

        // Filter by stock status
        if ($request->filled('stock_status') && $request->stock_status !== 'all') {
            if ($request->stock_status === 'in_stock') {
                $query->where(function ($sq) {
                    $sq->where('track_stock', false)
                       ->orWhereHas('variants', fn ($vq) => $vq->where('is_active', true)->where('stock', '>', 0));
                });
            } elseif ($request->stock_status === 'low_stock') {
                $query->where('track_stock', true)
                    ->whereHas('variants', fn ($vq) => $vq->where('is_active', true)->where('stock', '>', 0)->where('stock', '<=', 5));
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('track_stock', true)
                    ->whereDoesntHave('variants', fn ($vq) => $vq->where('is_active', true)->where('stock', '>', 0));
            }
        }

        // Filter by featured
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        // Search
        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('slug', 'like', "%{$term}%")
                  ->orWhere('model_no', 'like', "%{$term}%")
                  ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$term}%"))
                  ->orWhereHas('seller', fn ($s) => $s->where('name', 'like', "%{$term}%"))
                  ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', "%{$term}%"));
            });
        }

        // Sorting
        switch ($request->input('sort', 'latest')) {
            case 'oldest':
                $query->oldest();
                break;
            case 'title_asc':
                $query->orderBy('title');
                break;
            case 'price_asc':
                $query->withMin('variants', 'price')->orderBy('variants_min_price');
                break;
            case 'price_desc':
                $query->withMin('variants', 'price')->orderByDesc('variants_min_price');
                break;
            case 'stock_asc':
                $query->withSum('variants', 'stock')->orderBy('variants_sum_stock');
                break;
            default:
                $query->latest();
                break;
        }

        $products = $query->paginate(15)->withQueryString();

        // Counts for filter pills
        $counts = [
            'all' => Product::count(),
            'wholesale' => Product::trading()->count(),
            'retail' => Product::retail()->count(),
            'featured' => Product::where('is_featured', true)->count(),
            'pending' => Product::where('status', 'pending')->count(),
        ];

        $categories = Category::with('parent')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get(['id', 'name']);
        $sellers = User::whereHas('products')->orderBy('name')->get(['id', 'name']);

        return view('admin.products.index', compact('products', 'counts', 'categories', 'brands', 'sellers'));
    }

    public function create()
    {
        $categories = Category::with('parent.parent')->orderBy('name')->get();
        $oldCategoryId = old('category_id');
        $brands = $oldCategoryId && ($cat = Category::find((int) $oldCategoryId))
            ? Brand::active()->forCategoryBranch($cat)->orderBy('name')->get()
            : collect();
        $units = Unit::orderBy('name')->get();
        $sellers = User::whereHas('role', fn ($q) => $q->whereIn('name', ['member', 'admin']))->orderBy('name')->get();
        $colorAttribute = Attribute::with(['options' => fn ($q) => $q->orderBy('sort_order')->orderBy('label')])
            ->where('input_type', 'color')
            ->orWhereRaw('LOWER(name) = ?', ['color'])
            ->first();
        $sizeAttribute = Attribute::with(['options' => fn ($q) => $q->orderBy('sort_order')->orderBy('label')])
            ->whereRaw('LOWER(name) = ?', ['size'])
            ->first();

        $initialCategoryAttributes = $oldCategoryId && isset($cat)
            ? $this->formService->categoryAttributesPayload($cat, old('sale_type'))
            : ['details' => [], 'axes' => []];

        return view('admin.products.create', compact(
            'categories',
            'brands',
            'units',
            'sellers',
            'colorAttribute',
            'sizeAttribute',
            'initialCategoryAttributes'
        ));
    }

    /**
     * AJAX: Return category-specific non-variant attributes and variant axes.
     */
    public function categoryAttributes(Request $request, Category $category)
    {
        $saleType = $request->query('sale_type');
        return response()->json(
            $this->formService->categoryAttributesPayload($category, $saleType)
        );
    }

    /**
     * AJAX: Create a new colour option inside the existing Colour attribute without leaving the product form.
     */
    public function quickColor(Request $request)
    {
        $data = $request->validate([
            'label'     => 'required|string|max:100',
            'color_hex' => ['nullable', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
        ], [
            'color_hex.regex' => 'Enter a valid HEX colour code (e.g. #FF5733).',
        ]);

        $option = $this->formService->createQuickColor($data['label'], $data['color_hex'] ?? null);

        return response()->json([
            'ok'     => true,
            'option' => [
                'id'        => $option->id,
                'label'     => $option->label,
                'value'     => $option->value,
                'color_hex' => $option->color_hex,
            ],
        ], 201);
    }

    /**
     * AJAX: Create a new option for Size or any selectable attribute without leaving the product form.
     */
    public function quickOption(Request $request)
    {
        $data = $request->validate([
            'attribute_id'   => 'nullable|integer|exists:attributes,id',
            'attribute_name' => 'nullable|string|max:100',
            'label'          => 'required|string|max:100',
            'color_hex'      => ['nullable', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
        ]);

        $option = $this->formService->createQuickOption(
            !empty($data['attribute_id']) ? (int) $data['attribute_id'] : null,
            $data['attribute_name'] ?? null,
            $data['label'],
            $data['color_hex'] ?? null
        );

        return response()->json([
            'ok'     => true,
            'option' => [
                'id'           => $option->id,
                'attribute_id' => $option->attribute_id,
                'label'        => $option->label,
                'value'        => $option->value,
                'color_hex'    => $option->color_hex,
            ],
        ], 201);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'                        => 'required|string|max:300',
            'slug'                         => 'nullable|string|max:300|unique:products,slug',
            'user_id'                      => 'nullable|exists:users,id',
            'category_id'                  => 'nullable|exists:categories,id',
            'brand_id'                     => 'nullable|exists:brands,id',
            'unit_id'                      => 'required|exists:units,id',
            'sale_type'                    => 'required|in:retail,wholesale,both',
            'pricing_mode'                 => 'nullable|in:common,variant',
            'model_no'                     => 'nullable|string|max:100',
            'short_description'            => 'nullable|string|max:500',
            'description'                  => 'nullable|string',
            'offer_text'                   => 'nullable|string|max:150',
            'is_featured'                  => 'nullable|boolean',
            'is_assured'                   => 'nullable|boolean',
            'status'                       => 'required|in:active,pending,draft,rejected',
            'price'                        => 'nullable|numeric|min:0',
            'mrp'                          => 'nullable|numeric|min:0',
            'stock'                        => 'nullable|numeric|min:0',
            'min_order_qty'                => 'nullable|numeric|min:1',
            'max_order_qty'                => 'nullable|numeric|min:1',
            'pack_qty'                     => 'nullable|numeric|min:1',
            'product_details'              => 'nullable|array',
            'image'                        => 'nullable|image|max:5120',
            'image_url'                    => 'nullable|url|max:500',
            'gallery_images'               => 'nullable|array',
            'gallery_images.*'             => 'image|mimes:jpg,jpeg,png,webp,avif|max:5120',
            'primary_new_index'            => 'nullable|integer|min:0',
            'tiers'                        => 'nullable|array',
            'tiers.*.id'                   => 'nullable|integer',
            'tiers.*.min_qty'              => 'nullable|numeric|min:1',
            'tiers.*.max_qty'              => 'nullable|numeric|min:1',
            'tiers.*.price'                => 'nullable|numeric|min:0',
            'new_variants'                 => 'nullable|array',
            'new_variants.*.color_option_id' => 'nullable|integer|exists:attribute_options,id',
            'new_variants.*.size_option_id'  => 'nullable|integer|exists:attribute_options,id',
            'new_variants.*.sku'           => 'nullable|string|max:100',
            'new_variants.*.price'         => 'nullable|numeric|min:0',
            'new_variants.*.mrp'           => 'nullable|numeric|min:0',
            'new_variants.*.stock'         => 'nullable|numeric|min:0',
            'new_variant_tiers'            => 'nullable|array',
            'color_images'                 => 'nullable|array',
            'color_images.*'               => 'nullable|array',
            'color_images.*.*'             => 'image|mimes:jpg,jpeg,png,webp,avif|max:5120',
            'color_primary_new_index'      => 'nullable|array',
            'variants'                     => 'nullable|array',
            'variants.*.sku'               => 'nullable|string|max:100',
            'variants.*.price'             => 'nullable|numeric|min:0',
            'variants.*.mrp'               => 'nullable|numeric|min:0',
            'variants.*.stock'             => 'nullable|numeric|min:0',
            'variant_images'               => 'nullable|array',
            'variant_images.*'             => 'nullable|image|max:5120',
        ]);

        if (!empty($validated['brand_id'])) {
            if (empty($validated['category_id'])) {
                return back()->withInput()->withErrors([
                    'brand_id' => 'Please select a category before assigning a brand.',
                ]);
            }
            if (!Brand::isValidForCategory((int) $validated['brand_id'], (int) $validated['category_id'])) {
                return back()->withInput()->withErrors([
                    'brand_id' => 'Selected brand is not active or not assigned to the selected category.',
                ]);
            }
        }

        $admin = auth('admin')->user() ?: User::first();
        $userId = !empty($validated['user_id']) ? (int) $validated['user_id'] : ($admin ? $admin->id : 1);

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        if (Product::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(5));
        }

        $pricingMode = $validated['pricing_mode'] ?? 'common';
        $newVariantsInput = collect($request->input('new_variants', []))
            ->filter(fn ($v) => is_array($v) && (!empty($v['color_option_id']) || !empty($v['size_option_id']) || !empty($v['sku'])))
            ->values();

        if ($pricingMode === 'variant' && $newVariantsInput->isNotEmpty()) {
            foreach ($newVariantsInput as $i => $nv) {
                if (!isset($nv['price']) || $nv['price'] === '') {
                    throw ValidationException::withMessages([
                        "new_variants.{$i}.price" => 'Each variant requires a Selling Price when using variant-specific pricing.',
                    ]);
                }
            }
        } else {
            if (!isset($validated['price']) || $validated['price'] === '') {
                throw ValidationException::withMessages([
                    'price' => 'Please enter a Selling Price for this product.',
                ]);
            }
        }

        // Validate duplicate colour/size combinations
        $seenCombos = [];
        foreach ($newVariantsInput as $nv) {
            $cId = !empty($nv['color_option_id']) ? (int) $nv['color_option_id'] : 0;
            $sId = !empty($nv['size_option_id']) ? (int) $nv['size_option_id'] : 0;
            if ($cId > 0 || $sId > 0) {
                $comboKey = "{$cId}:{$sId}";
                if (isset($seenCombos[$comboKey])) {
                    throw ValidationException::withMessages([
                        'new_variants' => 'Duplicate colour and size combination detected in variants.',
                    ]);
                }
                $seenCombos[$comboKey] = true;
            }
        }

        // Validate wholesale tiers (common vs per-variant)
        if (in_array($validated['sale_type'], ['wholesale', 'both'])) {
            if ($pricingMode === 'variant' && $newVariantsInput->isNotEmpty()) {
                foreach ((array) $request->input('new_variant_tiers', []) as $vIdx => $vTiers) {
                    $this->formService->validateTiersNoOverlap((array) $vTiers, "new_variant_tiers.{$vIdx}");
                }
            } elseif (!empty($validated['tiers'])) {
                $this->formService->validateTiersNoOverlap($validated['tiers'], 'tiers');
            }
        }

        $createdPaths = [];

        try {
            DB::transaction(function () use ($request, $validated, $userId, $slug, $pricingMode, $newVariantsInput, &$createdPaths) {
                $product = Product::create([
                    'user_id'            => $userId,
                    'category_id'        => $validated['category_id'] ?? null,
                    'brand_id'           => $validated['brand_id'] ?? null,
                    'unit_id'            => $validated['unit_id'],
                    'title'              => $validated['title'],
                    'slug'               => $slug,
                    'model_no'           => $validated['model_no'] ?? null,
                    'short_description'  => $validated['short_description'] ?? null,
                    'description'        => $validated['description'] ?? null,
                    'sale_type'          => $validated['sale_type'],
                    'offer_text'         => $validated['offer_text'] ?? null,
                    'min_order_qty'      => !empty($validated['min_order_qty']) ? $validated['min_order_qty'] : 1,
                    'max_order_qty'      => $validated['max_order_qty'] ?? null,
                    'pack_qty'           => !empty($validated['pack_qty']) ? $validated['pack_qty'] : 1,
                    'is_featured'        => $request->boolean('is_featured'),
                    'is_assured'         => $request->boolean('is_assured'),
                    'status'             => $validated['status'],
                    'published_at'       => $validated['status'] === 'active' ? now() : null,
                    'rating_avg'         => 4.5,
                    'rating_count'       => 1,
                ]);

                $this->formService->saveCategoryDetails($product, (array) $request->input('product_details', []));

                $createdVariants = [];
                if ($newVariantsInput->isNotEmpty()) {
                    $createdVariants = $this->createCustomVariants($product, $newVariantsInput->all(), $validated, true, $pricingMode);
                } else {
                    $commonPrice = (float) ($validated['price'] ?? 0);
                    $commonMrp   = !empty($validated['mrp']) ? (float) $validated['mrp'] : $commonPrice;
                    $createdVariants[] = ProductVariant::create([
                        'product_id' => $product->id,
                        'sku'        => 'SKU-' . strtoupper(Str::slug($product->title)) . '-' . $product->id,
                        'price'      => $commonPrice,
                        'mrp'        => $commonMrp,
                        'stock'      => $validated['stock'] ?? 100,
                        'is_default' => true,
                        'is_active'  => true,
                    ]);
                }

                if (in_array($validated['sale_type'], ['wholesale', 'both'])) {
                    if ($pricingMode === 'variant' && $newVariantsInput->isNotEmpty()) {
                        $newVarTiers = (array) $request->input('new_variant_tiers', []);
                        foreach ($createdVariants as $idx => $cVar) {
                            if (!empty($newVarTiers[$idx])) {
                                $this->formService->syncWholesaleTiers($product, $cVar->id, (array) $newVarTiers[$idx], false);
                            }
                        }
                    } elseif (!empty($validated['tiers'])) {
                        $this->formService->syncWholesaleTiers($product, null, $validated['tiers'], true);
                    }
                }

                $this->formService->syncListingSummary($product);

                // Store multiple product gallery images
                if ($request->hasFile('gallery_images')) {
                    $files = array_values(array_filter($request->file('gallery_images'), fn ($f) => $f && $f->isValid()));
                    $primaryIdx = (int) $request->input('primary_new_index', 0);
                    if ($primaryIdx < 0 || $primaryIdx >= count($files)) {
                        $primaryIdx = 0;
                    }
                    foreach ($files as $idx => $file) {
                        $img = $this->imageService->store($product, $file, $idx + 1, null, null, $idx === $primaryIdx);
                        $createdPaths[] = $img->path;
                    }
                } elseif ($request->hasFile('image')) {
                    $img = $this->imageService->store($product, $request->file('image'), 1, null, null, true);
                    $createdPaths[] = $img->path;
                } elseif ($request->filled('image_url')) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'path'       => $request->input('image_url'),
                        'alt'        => $product->title,
                        'sort_order' => 1,
                        'is_primary' => true,
                    ]);
                }

                // Store colour-grouped images (shared across all sizes of the same colour)
                $colorFiles = $request->file('color_images', []);
                if (is_array($colorFiles) && !empty($colorFiles)) {
                    foreach ($colorFiles as $colorOptId => $files) {
                        $colorOptId = (int) $colorOptId;
                        if ($colorOptId <= 0 || !is_array($files)) {
                            continue;
                        }
                        $validFiles = array_values(array_filter($files, fn ($f) => $f && $f->isValid()));
                        $pIdx = (int) $request->input("color_primary_new_index.{$colorOptId}", 0);
                        if ($pIdx < 0 || $pIdx >= count($validFiles)) {
                            $pIdx = 0;
                        }
                        foreach ($validFiles as $idx => $file) {
                            $img = $this->imageService->store($product, $file, $idx + 1, $colorOptId, null, $idx === $pIdx);
                            $createdPaths[] = $img->path;
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            foreach ($createdPaths as $path) {
                if (str_starts_with($path, 'uploads/products/')) {
                    File::delete(public_path($path));
                }
            }
            throw $e;
        }

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        $product->load([
            'seller.role',
            'category.parent',
            'brand',
            'unit',
            'defaultVariant',
            'images.option',
            'priceTiers' => fn($q) => $q->orderBy('min_qty'),
            'variants.attributeValues.attribute',
            'variants.attributeValues.option',
        ]);

        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->load([
            'seller.role',
            'category.parent',
            'brand',
            'unit',
            'defaultVariant',
            'images.option',
            'priceTiers' => fn($q) => $q->orderBy('min_qty'),
            'variants.attributeValues.attribute',
            'variants.attributeValues.option',
        ]);

        $categories = Category::with('parent.parent')->orderBy('name')->get();
        $activeCatId = old('category_id', $product->category_id);
        $activeCat = $activeCatId ? Category::find((int) $activeCatId) : null;
        $brands = $activeCat
            ? Brand::active()->forCategoryBranch($activeCat)->orderBy('name')->get()
            : collect();

        $hasInvalidBrand = $product->brand_id
            && !Brand::isValidForCategory((int) $product->brand_id, $activeCat?->id);

        $units = Unit::orderBy('name')->get();
        $sellers = User::whereHas('role', fn($q) => $q->whereIn('name', ['member', 'admin']))->orderBy('name')->get();
        $colorAttribute = Attribute::with(['options' => fn ($q) => $q->orderBy('sort_order')->orderBy('label')])
            ->where('input_type', 'color')
            ->orWhereRaw('LOWER(name) = ?', ['color'])
            ->first();
        $sizeAttribute = Attribute::with(['options' => fn ($q) => $q->orderBy('sort_order')->orderBy('label')])
            ->whereRaw('LOWER(name) = ?', ['size'])
            ->first();

        $allSortedImages = $product->images
            ->sortBy([['is_primary', 'desc'], ['sort_order', 'asc'], ['id', 'asc']])
            ->values();

        $generalImages = $allSortedImages
            ->filter(fn ($img) => is_null($img->attribute_option_id) && is_null($img->variant_id))
            ->values();

        $colorGroups = [];
        $nonColorVariants = collect();

        foreach ($product->variants as $v) {
            $colorAv = $v->attributeValues->first(function ($av) {
                return $av->attribute && ($av->attribute->input_type === 'color' || strtolower($av->attribute->name) === 'color');
            });

            if ($colorAv && $colorAv->attribute_option_id) {
                $optId = (int) $colorAv->attribute_option_id;
                if (!isset($colorGroups[$optId])) {
                    $colorGroups[$optId] = [
                        'option_id' => $optId,
                        'option'    => $colorAv->option,
                        'variants'  => collect(),
                        'images'    => $allSortedImages->where('attribute_option_id', $optId)->values(),
                    ];
                }
                $colorGroups[$optId]['variants']->push($v);
            } else {
                $nonColorVariants->push($v);
            }
        }

        $activeVariants = $product->variants->where('is_active', true)->values();
        $hasVariantPrices = $activeVariants->count() > 1 && (
            $activeVariants->pluck('price')->map(fn ($p) => (float) $p)->unique()->count() > 1
            || $activeVariants->pluck('mrp')->map(fn ($m) => (float) $m)->unique()->count() > 1
        );
        $hasVariantTiers = $product->priceTiers->where('price_type', 'wholesale')->whereNotNull('variant_id')->isNotEmpty();
        $pricingMode = old('pricing_mode', ($hasVariantPrices || $hasVariantTiers) ? 'variant' : 'common');

        $commonTiers = $product->priceTiers->where('price_type', 'wholesale')->whereNull('variant_id')->sortBy('min_qty')->values();
        if ($commonTiers->isEmpty() && $pricingMode === 'common') {
            $commonTiers = $product->priceTiers->where('price_type', 'wholesale')->sortBy('min_qty')->values();
        }
        $variantTiersMap = $product->priceTiers
            ->where('price_type', 'wholesale')
            ->whereNotNull('variant_id')
            ->sortBy('min_qty')
            ->groupBy('variant_id');

        $initialCategoryAttributes = $activeCat
            ? $this->formService->categoryAttributesPayload($activeCat, old('sale_type', $product->sale_type), $product)
            : ['details' => [], 'axes' => []];

        return view('admin.products.edit', compact(
            'product',
            'categories',
            'brands',
            'hasInvalidBrand',
            'units',
            'sellers',
            'colorAttribute',
            'sizeAttribute',
            'generalImages',
            'colorGroups',
            'nonColorVariants',
            'pricingMode',
            'commonTiers',
            'variantTiersMap',
            'initialCategoryAttributes'
        ));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'user_id'                        => 'nullable|exists:users,id',
            'title'                          => 'required|string|max:300',
            'slug'                           => 'nullable|string|max:300|unique:products,slug,' . $product->id,
            'category_id'                    => 'nullable|exists:categories,id',
            'brand_id'                       => 'nullable|exists:brands,id',
            'unit_id'                        => 'required|exists:units,id',
            'sale_type'                      => 'required|in:retail,wholesale,both',
            'pricing_mode'                   => 'nullable|in:common,variant',
            'model_no'                       => 'nullable|string|max:100',
            'short_description'              => 'nullable|string|max:500',
            'description'                    => 'nullable|string',
            'offer_text'                     => 'nullable|string|max:150',
            'is_featured'                    => 'nullable|boolean',
            'is_assured'                     => 'nullable|boolean',
            'status'                         => 'required|in:active,pending,draft,rejected',
            'price'                          => 'nullable|numeric|min:0',
            'mrp'                            => 'nullable|numeric|min:0',
            'stock'                          => 'nullable|numeric|min:0',
            'min_order_qty'                  => 'nullable|numeric|min:1',
            'max_order_qty'                  => 'nullable|numeric|min:1',
            'pack_qty'                       => 'nullable|numeric|min:1',
            'product_details'                => 'nullable|array',
            'image'                          => 'nullable|image|max:5120',
            'image_url'                      => 'nullable|url|max:500',
            'gallery_images'                 => 'nullable|array',
            'gallery_images.*'               => 'image|mimes:jpg,jpeg,png,webp,avif|max:5120',
            'primary_image_id'               => 'nullable|integer',
            'primary_new_index'              => 'nullable|integer|min:0',
            'remove_image_ids'               => 'nullable|array',
            'remove_image_ids.*'             => 'integer',
            'tiers'                          => 'nullable|array',
            'tiers.*.id'                     => 'nullable|integer',
            'tiers.*.min_qty'                => 'nullable|numeric|min:1',
            'tiers.*.max_qty'                => 'nullable|numeric|min:1',
            'tiers.*.price'                  => 'nullable|numeric|min:0',
            'variants'                       => 'nullable|array',
            'variants.*.sku'                 => 'nullable|string|max:100',
            'variants.*.price'               => 'nullable|numeric|min:0',
            'variants.*.mrp'                 => 'nullable|numeric|min:0',
            'variants.*.stock'               => 'nullable|numeric|min:0',
            'variant_tiers'                  => 'nullable|array',
            'remove_variant_ids'             => 'nullable|array',
            'remove_variant_ids.*'           => 'integer',
            'new_variants'                   => 'nullable|array',
            'new_variants.*.color_option_id' => 'nullable|integer|exists:attribute_options,id',
            'new_variants.*.size_option_id'  => 'nullable|integer|exists:attribute_options,id',
            'new_variants.*.sku'             => 'nullable|string|max:100',
            'new_variants.*.price'           => 'nullable|numeric|min:0',
            'new_variants.*.mrp'             => 'nullable|numeric|min:0',
            'new_variants.*.stock'           => 'nullable|numeric|min:0',
            'new_variant_tiers'              => 'nullable|array',
            'color_images'                   => 'nullable|array',
            'color_images.*'                 => 'nullable|array',
            'color_images.*.*'               => 'image|mimes:jpg,jpeg,png,webp,avif|max:5120',
            'color_primary'                  => 'nullable|array',
            'color_primary_new_index'        => 'nullable|array',
            'variant_multi_images'           => 'nullable|array',
            'variant_multi_images.*'         => 'nullable|array',
            'variant_multi_images.*.*'       => 'image|mimes:jpg,jpeg,png,webp,avif|max:5120',
            'variant_primary'                => 'nullable|array',
            'variant_primary_new_index'      => 'nullable|array',
            'variant_images'                 => 'nullable|array',
            'variant_images.*'               => 'nullable|image|max:5120',
        ]);

        if (!empty($validated['brand_id'])) {
            if (empty($validated['category_id'])) {
                return back()->withInput()->withErrors([
                    'brand_id' => 'Please select a category before assigning a brand.',
                ]);
            }
            if (!Brand::isValidForCategory((int) $validated['brand_id'], (int) $validated['category_id'])) {
                return back()->withInput()->withErrors([
                    'brand_id' => 'Selected brand is not active or not assigned to the selected category.',
                ]);
            }
        }

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : $product->slug;

        $updateData = [
            'category_id'        => $validated['category_id'] ?? null,
            'brand_id'           => $validated['brand_id'] ?? null,
            'unit_id'            => $validated['unit_id'],
            'title'              => $validated['title'],
            'slug'               => $slug,
            'model_no'           => $validated['model_no'] ?? null,
            'short_description'  => $validated['short_description'] ?? null,
            'description'        => $validated['description'] ?? null,
            'sale_type'          => $validated['sale_type'],
            'offer_text'         => $validated['offer_text'] ?? null,
            'min_order_qty'      => !empty($validated['min_order_qty']) ? $validated['min_order_qty'] : 1,
            'max_order_qty'      => $validated['max_order_qty'] ?? null,
            'pack_qty'           => !empty($validated['pack_qty']) ? $validated['pack_qty'] : 1,
            'is_featured'        => $request->boolean('is_featured'),
            'is_assured'         => $request->boolean('is_assured'),
            'status'             => $validated['status'],
            'published_at'       => $validated['status'] === 'active' ? ($product->published_at ?: now()) : null,
        ];
        if (!empty($validated['user_id'])) {
            $updateData['user_id'] = (int) $validated['user_id'];
        }

        $pricingMode = $validated['pricing_mode'] ?? 'common';
        $newVariantsInput = collect($request->input('new_variants', []))
            ->filter(fn ($v) => is_array($v) && (!empty($v['color_option_id']) || !empty($v['size_option_id']) || !empty($v['sku'])))
            ->values();

        if ($pricingMode === 'common' && (!isset($validated['price']) || $validated['price'] === '')) {
            throw ValidationException::withMessages([
                'price' => 'Please enter a common Selling Price for this product.',
            ]);
        }

        if (in_array($validated['sale_type'], ['wholesale', 'both'])) {
            if ($pricingMode === 'variant') {
                foreach ((array) $request->input('variant_tiers', []) as $vId => $vTiers) {
                    $this->formService->validateTiersNoOverlap((array) $vTiers, "variant_tiers.{$vId}");
                }
                foreach ((array) $request->input('new_variant_tiers', []) as $vIdx => $vTiers) {
                    $this->formService->validateTiersNoOverlap((array) $vTiers, "new_variant_tiers.{$vIdx}");
                }
            } else {
                $this->formService->validateTiersNoOverlap((array) $request->input('tiers', []), 'tiers');
            }
        }

        $createdPaths = [];

        try {
            DB::transaction(function () use ($request, $product, $validated, $updateData, $pricingMode, $newVariantsInput, &$createdPaths) {
                $product->update($updateData);
                $this->formService->saveCategoryDetails($product, (array) $request->input('product_details', []));

                // Remove variants marked for deletion (keep at least 1 if none left)
                $removeVarIds = array_filter(array_map('intval', (array) $request->input('remove_variant_ids', [])));
                if (!empty($removeVarIds)) {
                    $remainingCount = $product->variants()->whereNotIn('id', $removeVarIds)->count() + $newVariantsInput->count();
                    if ($remainingCount > 0) {
                        ProductPriceTier::where('product_id', $product->id)->whereIn('variant_id', $removeVarIds)->delete();
                        ProductVariant::where('product_id', $product->id)->whereIn('id', $removeVarIds)->delete();
                    }
                }

                $commonPrice = (float) ($validated['price'] ?? ($product->defaultVariant?->price ?? 0));
                $commonMrp   = !empty($validated['mrp']) ? (float) $validated['mrp'] : $commonPrice;

                // Update default variant when in common mode or when no custom variants exist
                $variant = $product->defaultVariant ?: ProductVariant::where('product_id', $product->id)->first();
                if ($variant) {
                    if ($pricingMode === 'common') {
                        $variant->price = $commonPrice;
                        $variant->mrp   = $commonMrp;
                    }
                    if ($request->filled('stock') && !$request->has("variants.{$variant->id}.stock")) {
                        $variant->stock = $validated['stock'];
                    }
                    $variant->is_active = true;
                    $variant->save();
                }

                // Handle existing variant updates (sku, stock, and price/mrp in variant mode; common price/mrp in common mode)
                if ($request->has('variants') && is_array($request->input('variants'))) {
                    foreach ($request->input('variants') as $vId => $vData) {
                        $vRecord = ProductVariant::where('id', $vId)->where('product_id', $product->id)->first();
                        if ($vRecord) {
                            if (isset($vData['sku']) && $vData['sku'] !== '') {
                                $vRecord->sku = $vData['sku'];
                            }
                            if ($pricingMode === 'common') {
                                $vRecord->price = $commonPrice;
                                $vRecord->mrp   = $commonMrp;
                            } else {
                                if (isset($vData['price']) && $vData['price'] !== '') {
                                    $vRecord->price = $vData['price'];
                                }
                                if (isset($vData['mrp']) && $vData['mrp'] !== '') {
                                    $vRecord->mrp = $vData['mrp'];
                                }
                            }
                            if (isset($vData['stock']) && $vData['stock'] !== '') {
                                $vRecord->stock = $vData['stock'];
                            }
                            $vRecord->save();
                        }
                    }
                } elseif ($pricingMode === 'common') {
                    ProductVariant::where('product_id', $product->id)->update([
                        'price' => $commonPrice,
                        'mrp'   => $commonMrp,
                    ]);
                }

                // Create any newly added variants
                $createdNewVariants = [];
                if ($newVariantsInput->isNotEmpty()) {
                    $createdNewVariants = $this->createCustomVariants($product, $newVariantsInput->all(), $validated, false, $pricingMode);
                }

                // Sync wholesale price tiers (common vs per-variant)
                if (in_array($validated['sale_type'], ['wholesale', 'both'])) {
                    if ($pricingMode === 'variant') {
                        $varTiersInput = (array) $request->input('variant_tiers', []);
                        foreach ($varTiersInput as $vId => $vTiers) {
                            $vRecord = ProductVariant::where('id', (int) $vId)->where('product_id', $product->id)->first();
                            if ($vRecord) {
                                $this->formService->syncWholesaleTiers($product, $vRecord->id, (array) $vTiers, false);
                            }
                        }
                        $newVarTiersInput = (array) $request->input('new_variant_tiers', []);
                        foreach ($createdNewVariants as $idx => $cVar) {
                            if (!empty($newVarTiersInput[$idx])) {
                                $this->formService->syncWholesaleTiers($product, $cVar->id, (array) $newVarTiersInput[$idx], false);
                            }
                        }
                        // Remove stale product-level common tiers when switched to variant mode
                        ProductPriceTier::where('product_id', $product->id)->where('price_type', 'wholesale')->whereNull('variant_id')->delete();
                    } else {
                        $this->formService->syncWholesaleTiers($product, null, (array) $request->input('tiers', []), true);
                    }
                } else {
                    ProductPriceTier::where('product_id', $product->id)->where('price_type', 'wholesale')->delete();
                }

                $this->formService->syncListingSummary($product);

                // Remove individual images requested for deletion (strictly scoped to this product)
                $removeIds = array_filter(array_map('intval', (array) $request->input('remove_image_ids', [])));
                if (!empty($removeIds)) {
                    $toRemove = ProductImage::where('product_id', $product->id)->whereIn('id', $removeIds)->get();
                    foreach ($toRemove as $remImg) {
                        $this->imageService->delete($remImg);
                    }
                }

                // Upload additional general gallery images (preserving existing images)
                $newPrimaryId = null;
                if ($request->hasFile('gallery_images')) {
                    $files = array_values(array_filter($request->file('gallery_images'), fn ($f) => $f && $f->isValid()));
                    $maxSort = (int) ProductImage::where('product_id', $product->id)
                        ->whereNull('attribute_option_id')
                        ->whereNull('variant_id')
                        ->max('sort_order');
                    $primaryNewIdx = $request->filled('primary_new_index') ? (int) $request->input('primary_new_index') : null;

                    foreach ($files as $idx => $file) {
                        $img = $this->imageService->store($product, $file, $maxSort + $idx + 1, null, null, false);
                        $createdPaths[] = $img->path;
                        if ($primaryNewIdx !== null && $idx === $primaryNewIdx) {
                            $newPrimaryId = $img->id;
                        }
                    }
                } elseif ($request->hasFile('image')) {
                    $maxSort = (int) ProductImage::where('product_id', $product->id)
                        ->whereNull('attribute_option_id')
                        ->whereNull('variant_id')
                        ->max('sort_order');
                    $img = $this->imageService->store($product, $request->file('image'), $maxSort + 1, null, null, false);
                    $createdPaths[] = $img->path;
                    $newPrimaryId = $img->id;
                } elseif ($request->filled('image_url')) {
                    $firstImg = ProductImage::where('product_id', $product->id)
                        ->whereNull('attribute_option_id')
                        ->whereNull('variant_id')
                        ->orderByDesc('is_primary')
                        ->orderBy('sort_order')
                        ->first();
                    if ($firstImg) {
                        $firstImg->update(['path' => $request->image_url]);
                    } else {
                        $img = ProductImage::create([
                            'product_id' => $product->id,
                            'path'       => $request->image_url,
                            'alt'        => $product->title,
                            'sort_order' => 1,
                            'is_primary' => true,
                        ]);
                        $newPrimaryId = $img->id;
                    }
                }

                // Update primary general gallery image
                $chosenPrimaryId = $newPrimaryId ?: ($request->filled('primary_image_id') ? (int) $request->input('primary_image_id') : null);
                if ($chosenPrimaryId) {
                    $exists = ProductImage::where('product_id', $product->id)
                        ->whereNull('attribute_option_id')
                        ->whereNull('variant_id')
                        ->where('id', $chosenPrimaryId)
                        ->exists();
                    if ($exists) {
                        ProductImage::where('product_id', $product->id)
                            ->whereNull('attribute_option_id')
                            ->whereNull('variant_id')
                            ->update(['is_primary' => false]);
                        ProductImage::where('id', $chosenPrimaryId)->update(['is_primary' => true]);
                    }
                }
                $this->imageService->ensurePrimary($product, null, null);

                // Upload & manage colour-grouped images (shared across all sizes of the same colour)
                $colorPrimarySelections = (array) $request->input('color_primary', []);
                $colorNewPrimaryIdx = (array) $request->input('color_primary_new_index', []);
                $colorFiles = $request->file('color_images', []);
                if (is_array($colorFiles) && !empty($colorFiles)) {
                    foreach ($colorFiles as $colorOptId => $files) {
                        $colorOptId = (int) $colorOptId;
                        if ($colorOptId <= 0 || !is_array($files)) {
                            continue;
                        }
                        $validFiles = array_values(array_filter($files, fn ($f) => $f && $f->isValid()));
                        $maxSort = (int) ProductImage::where('product_id', $product->id)
                            ->where('attribute_option_id', $colorOptId)
                            ->max('sort_order');
                        $pNewIdx = isset($colorNewPrimaryIdx[$colorOptId]) && $colorNewPrimaryIdx[$colorOptId] !== ''
                            ? (int) $colorNewPrimaryIdx[$colorOptId]
                            : null;

                        foreach ($validFiles as $idx => $file) {
                            $img = $this->imageService->store($product, $file, $maxSort + $idx + 1, $colorOptId, null, false);
                            $createdPaths[] = $img->path;
                            if ($pNewIdx !== null && $idx === $pNewIdx) {
                                $colorPrimarySelections[$colorOptId] = $img->id;
                            }
                        }
                    }
                }
                foreach ($colorPrimarySelections as $colorOptId => $imgId) {
                    $colorOptId = (int) $colorOptId;
                    $imgId = (int) $imgId;
                    if ($colorOptId > 0 && $imgId > 0) {
                        $exists = ProductImage::where('product_id', $product->id)
                            ->where('attribute_option_id', $colorOptId)
                            ->where('id', $imgId)
                            ->exists();
                        if ($exists) {
                            ProductImage::where('product_id', $product->id)
                                ->where('attribute_option_id', $colorOptId)
                                ->update(['is_primary' => false]);
                            ProductImage::where('id', $imgId)->update(['is_primary' => true]);
                        }
                    }
                }
                // Ensure each colour group with images has a primary
                $activeColorOptIds = ProductImage::where('product_id', $product->id)
                    ->whereNotNull('attribute_option_id')
                    ->distinct()
                    ->pluck('attribute_option_id');
                foreach ($activeColorOptIds as $cOptId) {
                    $this->imageService->ensurePrimary($product, (int) $cOptId, null);
                }

                // Upload & manage per-variant images (for products without colour attribute)
                $variantPrimarySelections = (array) $request->input('variant_primary', []);
                $variantNewPrimaryIdx = (array) $request->input('variant_primary_new_index', []);
                $variantMultiFiles = $request->file('variant_multi_images', []);
                if (is_array($variantMultiFiles) && !empty($variantMultiFiles)) {
                    foreach ($variantMultiFiles as $vId => $files) {
                        $vId = (int) $vId;
                        $var = ProductVariant::where('id', $vId)->where('product_id', $product->id)->first();
                        if (!$var || !is_array($files)) {
                            continue;
                        }
                        $validFiles = array_values(array_filter($files, fn ($f) => $f && $f->isValid()));
                        $maxSort = (int) ProductImage::where('product_id', $product->id)
                            ->where('variant_id', $vId)
                            ->max('sort_order');
                        $pNewIdx = isset($variantNewPrimaryIdx[$vId]) && $variantNewPrimaryIdx[$vId] !== ''
                            ? (int) $variantNewPrimaryIdx[$vId]
                            : null;

                        foreach ($validFiles as $idx => $file) {
                            $img = $this->imageService->store($product, $file, $maxSort + $idx + 1, null, $vId, false);
                            $createdPaths[] = $img->path;
                            if ($pNewIdx !== null && $idx === $pNewIdx) {
                                $variantPrimarySelections[$vId] = $img->id;
                            }
                        }
                    }
                }
                foreach ($variantPrimarySelections as $vId => $imgId) {
                    $vId = (int) $vId;
                    $imgId = (int) $imgId;
                    if ($vId > 0 && $imgId > 0) {
                        $exists = ProductImage::where('product_id', $product->id)
                            ->where('variant_id', $vId)
                            ->where('id', $imgId)
                            ->exists();
                        if ($exists) {
                            ProductImage::where('product_id', $product->id)
                                ->where('variant_id', $vId)
                                ->update(['is_primary' => false]);
                            ProductImage::where('id', $imgId)->update(['is_primary' => true]);
                        }
                    }
                }
                $activeVariantIds = ProductImage::where('product_id', $product->id)
                    ->whereNotNull('variant_id')
                    ->distinct()
                    ->pluck('variant_id');
                foreach ($activeVariantIds as $activeVId) {
                    $this->imageService->ensurePrimary($product, null, (int) $activeVId);
                }

                // Backward compatibility: single variant_images[vId] upload
                if ($request->hasFile('variant_images')) {
                    foreach ($request->file('variant_images') as $vId => $file) {
                        if (!$file || !$file->isValid()) {
                            continue;
                        }
                        $var = ProductVariant::where('id', $vId)->where('product_id', $product->id)->first();
                        if (!$var) {
                            continue;
                        }
                        $img = $this->imageService->store($product, $file, 1, null, (int) $vId, true);
                        $createdPaths[] = $img->path;
                    }
                }
            });
        } catch (\Throwable $e) {
            foreach ($createdPaths as $path) {
                if (str_starts_with($path, 'uploads/products/')) {
                    File::delete(public_path($path));
                }
            }
            throw $e;
        }

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    /**
     * Create variants with colour/size attribute bindings and options JSON cache.
     *
     * @return array<int, ProductVariant>
     */
    protected function createCustomVariants(
        Product $product,
        array $rows,
        array $validated,
        bool $markFirstDefault = true,
        string $pricingMode = 'common'
    ): array {
        $created = [];
        $hasExistingDefault = $product->variants()->where('is_default', true)->exists();
        $commonPrice = (float) ($validated['price'] ?? 0);
        $commonMrp   = !empty($validated['mrp']) ? (float) $validated['mrp'] : $commonPrice;

        foreach ($rows as $idx => $row) {
            $colorOpt = !empty($row['color_option_id']) ? AttributeOption::with('attribute')->find((int) $row['color_option_id']) : null;
            $sizeOpt  = !empty($row['size_option_id']) ? AttributeOption::with('attribute')->find((int) $row['size_option_id']) : null;

            $optionsJson = [];
            if ($colorOpt && $colorOpt->attribute) {
                $optionsJson[strtolower($colorOpt->attribute->name)] = $colorOpt->label ?? $colorOpt->value;
            }
            if ($sizeOpt && $sizeOpt->attribute) {
                $optionsJson[strtolower($sizeOpt->attribute->name)] = $sizeOpt->label ?? $sizeOpt->value;
            }

            $skuBase = !empty($row['sku'])
                ? trim($row['sku'])
                : 'SKU-' . strtoupper(Str::slug($product->title)) . '-' . $product->id . '-' . ($idx + 1) . '-' . strtoupper(Str::random(3));

            if (ProductVariant::where('sku', $skuBase)->exists()) {
                $skuBase .= '-' . strtoupper(Str::random(4));
            }

            if ($pricingMode === 'variant' && isset($row['price']) && $row['price'] !== '') {
                $price = (float) $row['price'];
                $mrp   = isset($row['mrp']) && $row['mrp'] !== '' ? (float) $row['mrp'] : $price;
            } else {
                $price = $commonPrice;
                $mrp   = $commonMrp;
            }
            $stock = isset($row['stock']) && $row['stock'] !== '' ? (float) $row['stock'] : (float) ($validated['stock'] ?? 100);

            $isDefault = $markFirstDefault && !$hasExistingDefault && $idx === 0;

            $v = ProductVariant::create([
                'product_id' => $product->id,
                'sku'        => $skuBase,
                'options'    => $optionsJson ?: null,
                'price'      => $price,
                'mrp'        => $mrp,
                'stock'      => $stock,
                'is_default' => $isDefault,
                'is_active'  => true,
            ]);

            if ($colorOpt && $colorOpt->attribute) {
                VariantAttributeValue::create([
                    'variant_id'          => $v->id,
                    'attribute_id'        => $colorOpt->attribute_id,
                    'attribute_option_id' => $colorOpt->id,
                ]);
            }
            if ($sizeOpt && $sizeOpt->attribute) {
                VariantAttributeValue::create([
                    'variant_id'          => $v->id,
                    'attribute_id'        => $sizeOpt->attribute_id,
                    'attribute_option_id' => $sizeOpt->id,
                ]);
            }

            $created[] = $v;
        }

        return $created;
    }

    protected function syncWholesaleTiers(Product $product, ?ProductVariant $variant, array $tiersData): void
    {
        $variantId = $variant?->id ?: $product->defaultVariant?->id;

        // 1. Gather all submitted existing tier IDs
        $submittedIds = collect($tiersData)
            ->pluck('id')
            ->filter(fn($id) => !empty($id))
            ->map(fn($id) => (int) $id)
            ->all();

        // 2. Safely delete removed wholesale tiers before updating/inserting
        // This avoids unique key collisions on (product_id, variant_id, price_type, min_qty)
        $deleteQuery = ProductPriceTier::where('product_id', $product->id)
            ->where('price_type', 'wholesale');
        if (!empty($submittedIds)) {
            $deleteQuery->whereNotIn('id', $submittedIds);
        }
        $deleteQuery->delete();

        // 3. Now update existing or create new tiers
        foreach ($tiersData as $row) {
            $minQty = isset($row['min_qty']) && $row['min_qty'] !== '' ? (float) $row['min_qty'] : null;
            $price  = isset($row['price']) && $row['price'] !== '' ? (float) $row['price'] : null;
            $maxQty = isset($row['max_qty']) && $row['max_qty'] !== '' ? (float) $row['max_qty'] : null;

            // Skip incomplete or empty rows
            if ($minQty === null || $price === null) {
                continue;
            }

            // Existing tier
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

            // New tier (or update if duplicate min_qty submitted)
            ProductPriceTier::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'price_type' => 'wholesale',
                    'min_qty'    => $minQty,
                ],
                [
                    'max_qty'    => $maxQty,
                    'price'      => $price,
                ]
            );
        }
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return back()->with('success', 'Product deleted.');
    }

    public function toggleFeatured(Product $product)
    {
        $product->update(['is_featured' => !$product->is_featured]);
        return back()->with('success', 'Product featured status updated.');
    }

    public function toggleAssured(Product $product)
    {
        $product->update(['is_assured' => !$product->is_assured]);
        return back()->with('success', 'Product assured status updated.');
    }

    public function updateStatus(Request $request, Product $product)
    {
        $request->validate(['status' => 'required|in:active,pending,rejected,draft']);
        $product->update([
            'status' => $request->status,
            'published_at' => $request->status === 'active' ? ($product->published_at ?: now()) : null,
        ]);
        return back()->with('success', 'Product status changed to ' . ucfirst($request->status));
    }
}

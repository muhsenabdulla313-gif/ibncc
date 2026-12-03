<?php

namespace App\Http\Controllers;
use App\Models\Category;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\ProductReview;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;


class ProductListingController extends Controller
{
      public function retail(Request $request)
    {
        
        return $this->listing($request, 'retail');
    }
private function getCategories()
{
    return Category::navbarTree();
}
    public function trading(Request $request)
    {
  
        return $this->listing($request, 'wholesale');
    }

    private function listing(Request $request, string $mode)
    {
        
        $categories = Category::navbarTree();

        $selectedCategory = $this->selectedCategory($request);

        $categoryIds = $selectedCategory
            ? $this->descendantCategoryIds($selectedCategory)
            : [];

        $query = Product::query()
            ->published()
            ->with([
                'category',
                'brand',
                'unit',
                'images',
                'variants' => fn ($q) => $q->where('is_active', true),
                'priceTiers' => fn ($q) => $q->orderBy('min_qty'),
            'attributes.group',
'attributes.options',
            ]);

        if ($request->filled('q')) {
            // When actively searching, return all published products across retail, wholesale, and both
            if ($request->filled('sale_type')) {
                $query->where('sale_type', $request->sale_type);
            }
        } else {
            if ($mode === 'retail') {
                $query->retail();
            } else {
                $query->trading()
                    ->whereHas('priceTiers', function ($q) {
                        $q->where('price_type', 'wholesale');
                    });
            }
        }

        if ($categoryIds) {
            $query->whereIn('category_id', $categoryIds);
        }

        $searchTerms = [];
        $matchedCategoryIds = [];
        $searchRelevanceSql = '0';

        if ($request->filled('q')) {
            $search = trim($request->q);
            $vocab = $this->getSearchVocabulary();
            $searchTerms = $this->expandSearchTerms($search, $vocab);
            $allTermStrings = array_keys($searchTerms);

            // Find all matching categories and their descendant category IDs
            $matchedCategories = Category::where('is_active', true)
                ->where(function ($catQ) use ($allTermStrings) {
                    foreach ($allTermStrings as $t) {
                        $catQ->orWhere('name', 'like', "%{$t}%")
                             ->orWhere('slug', 'like', "%{$t}%");
                    }
                })
                ->get();

            $matchedCategoryIds = $matchedCategories
                ->flatMap(fn (Category $cat) => $cat->descendantIds(true))
                ->unique()
                ->values()
                ->all();

            $query->where(function ($q) use ($allTermStrings, $matchedCategoryIds) {
                foreach ($allTermStrings as $term) {
                    $q->orWhere('title', 'like', "%{$term}%")
                        ->orWhere('model_no', 'like', "%{$term}%")
                        ->orWhere('short_description', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('brand', function ($brandQuery) use ($term) {
                            $brandQuery->where('name', 'like', "%{$term}%");
                        })
                        ->orWhereHas('tags', function ($tagQuery) use ($term) {
                            $tagQuery->where('name', 'like', "%{$term}%");
                        })
                        ->orWhereHas('variants', function ($variantQuery) use ($term) {
                            $variantQuery->where('sku', 'like', "%{$term}%")
                                ->orWhere('options', 'like', "%{$term}%");
                        });
                }

                if (!empty($matchedCategoryIds)) {
                    $q->orWhereIn('category_id', $matchedCategoryIds);
                }
            });

            $searchRelevanceSql = $this->buildSearchRelevanceSql($search, $searchTerms, $matchedCategoryIds);
        }

        // Derive category-scoped active brands from eligible published products before applying sidebar brand/facet filters
        $eligibleBrandIds = (clone $query)
            ->setEagerLoads([])
            ->select('products.brand_id')
            ->whereNotNull('products.brand_id')
            ->distinct();

        $brands = Brand::query()
            ->where('is_active', true)
            ->whereIn('id', $eligibleBrandIds)
            ->orderBy('name')
            ->get();

        // Compute price bounds across the category/search context before applying sidebar price/facet filters
        $priceBoundsQuery = (clone $query)->setEagerLoads([]);
        if ($request->filled('q')) {
            $priceRow = DB::query()
                ->fromSub(
                    $priceBoundsQuery->selectRaw("COALESCE((SELECT MIN(price) FROM product_variants WHERE product_variants.product_id = products.id AND product_variants.is_active = 1), (SELECT MIN(price) FROM product_price_tiers WHERE product_price_tiers.product_id = products.id AND product_price_tiers.price_type = 'wholesale'), 0) as p_min, COALESCE((SELECT MAX(price) FROM product_variants WHERE product_variants.product_id = products.id AND product_variants.is_active = 1), (SELECT MAX(price) FROM product_price_tiers WHERE product_price_tiers.product_id = products.id AND product_price_tiers.price_type = 'wholesale'), 0) as p_max"),
                    'pb'
                )
                ->selectRaw('MIN(p_min) as min_p, MAX(p_max) as max_p')
                ->first();
        } elseif ($mode === 'retail') {
            $priceRow = DB::table('product_variants')
                ->where('is_active', true)
                ->whereIn('product_id', $priceBoundsQuery->select('products.id'))
                ->selectRaw('MIN(price) as min_p, MAX(price) as max_p')
                ->first();
        } else {
            $priceRow = DB::table('product_price_tiers')
                ->where('price_type', 'wholesale')
                ->whereIn('product_id', $priceBoundsQuery->select('products.id'))
                ->selectRaw('MIN(price) as min_p, MAX(price) as max_p')
                ->first();
        }
        $priceBoundMin = $priceRow && $priceRow->min_p !== null ? (int) floor((float) $priceRow->min_p) : 0;
        $priceBoundMax = $priceRow && $priceRow->max_p !== null ? (int) ceil((float) $priceRow->max_p) : 1000;

        if ($request->filled('brand')) {
            $selectedBrands = array_values(array_filter(array_map('strval', (array) $request->brand), fn ($v) => $v !== ''));

            if (!empty($selectedBrands)) {
                $numericBrandIds = array_values(array_map('intval', array_filter($selectedBrands, 'is_numeric')));
                $query->whereHas('brand', function ($q) use ($selectedBrands, $numericBrandIds) {
                    $q->where('is_active', true)
                        ->where(function ($sub) use ($selectedBrands, $numericBrandIds) {
                            $sub->whereIn('slug', $selectedBrands)
                                ->orWhereIn('name', $selectedBrands);
                            if (!empty($numericBrandIds)) {
                                $sub->orWhereIn('id', $numericBrandIds);
                            }
                        });
                });
            }
        }

        if ($request->filled('min_price') || $request->filled('max_price')) {
            $min = $request->input('min_price');
            $max = $request->input('max_price');

            if ($request->filled('q')) {
                $query->where(function ($priceQ) use ($min, $max) {
                    $priceQ->whereHas('variants', function ($q) use ($min, $max) {
                        $q->where('is_active', true);
                        if ($min !== null && $min !== '') $q->where('price', '>=', $min);
                        if ($max !== null && $max !== '') $q->where('price', '<=', $max);
                    })->orWhereHas('priceTiers', function ($q) use ($min, $max) {
                        $q->where('price_type', 'wholesale');
                        if ($min !== null && $min !== '') $q->where('price', '>=', $min);
                        if ($max !== null && $max !== '') $q->where('price', '<=', $max);
                    });
                });
            } elseif ($mode === 'retail') {
                $query->whereHas('variants', function ($q) use ($min, $max) {
                    $q->where('is_active', true);

                    if ($min !== null && $min !== '') {
                        $q->where('price', '>=', $min);
                    }

                    if ($max !== null && $max !== '') {
                        $q->where('price', '<=', $max);
                    }
                });
            } else {
                $query->whereHas('priceTiers', function ($q) use ($min, $max) {
                    $q->where('price_type', 'wholesale');

                    if ($min !== null && $min !== '') {
                        $q->where('price', '>=', $min);
                    }

                    if ($max !== null && $max !== '') {
                        $q->where('price', '<=', $max);
                    }
                });
            }
        }

        if ($request->filled('availability')) {
            $availFilters = array_map('strtolower', (array) $request->availability);

            $wantsIn = in_array('in_stock', $availFilters, true) || in_array('in stock', $availFilters, true);
            $wantsOut = in_array('out_of_stock', $availFilters, true) || in_array('out of stock', $availFilters, true);

            if ($wantsIn && !$wantsOut) {
                $query->where(function ($aq) {
                    $aq->where('track_stock', false)
                        ->orWhereHas('variants', function ($q) {
                            $q->where('is_active', true)
                                ->whereColumn('stock', '>', 'reserved_stock');
                        });
                });
            } elseif ($wantsOut && !$wantsIn) {
                $query->where('track_stock', true)
                    ->whereDoesntHave('variants', function ($q) {
                        $q->where('is_active', true)
                            ->whereColumn('stock', '>', 'reserved_stock');
                    });
            }
        }

        if ($request->filled('rating')) {
            $minRating = min(array_map('floatval', (array) $request->rating));
            $query->where('rating_avg', '>=', $minRating);
        }

        if ($request->filled('discount')) {
            $discs = array_filter(array_map('intval', (array) $request->discount), fn ($d) => $d > 0);
            if (!empty($discs)) {
                $minDiscount = min($discs);
                $query->whereHas('variants', function ($vq) use ($minDiscount) {
                    $vq->where('is_active', true)
                        ->where('mrp', '>', 0)
                        ->whereColumn('mrp', '>', 'price')
                        ->whereRaw('ROUND(((mrp - price) / mrp) * 100) >= ?', [$minDiscount]);
                });
            }
        }

        if ($request->filled('min_moq') && $mode === 'wholesale') {
            $query->where('min_order_qty', '>=', $request->min_moq);
        }

        if ($request->filled('max_moq') && $mode === 'wholesale') {
            $query->where('min_order_qty', '<=', $request->max_moq);
        }

        $attributeFilters = (array) $request->input('attribute', []);

        foreach ($attributeFilters as $attributeId => $values) {
            $values = array_filter((array) $values);

            if (!$values) {
                continue;
            }

            $query->whereHas('attributes', function ($q) use ($attributeId, $values) {
                $q->where('attribute_id', $attributeId)
                    ->whereIn('attribute_option_id', $values);
            });
        }

        if ($request->filled('q')) {
            $query->selectRaw("products.*, COALESCE((SELECT MIN(price) FROM product_variants WHERE product_variants.product_id = products.id AND product_variants.is_active = 1), (SELECT MIN(price) FROM product_price_tiers WHERE product_price_tiers.product_id = products.id AND product_price_tiers.price_type = 'wholesale'), 0) as listing_price, {$searchRelevanceSql} as search_relevance");
        } elseif ($mode === 'retail') {
            $query->withMin(
                ['variants as listing_price' => fn ($q) => $q->where('is_active', true)],
                'price'
            );
        } else {
            $query->withMin(
                ['priceTiers as listing_price' => fn ($q) => $q->where('price_type', 'wholesale')],
                'price'
            );
        }

        $defaultSort = $request->filled('q') ? 'relevance' : 'latest';
        switch ($request->input('sort', $defaultSort)) {
            case 'price_asc':
            case 'price-asc':
                $query->orderBy('listing_price');
                break;

            case 'price_desc':
            case 'price-desc':
                $query->orderByDesc('listing_price');
                break;

            case 'rating':
                $query->orderByDesc('rating_avg');
                break;

            case 'popular':
            case 'popularity':
                $query->orderByDesc('rating_count');
                break;

            case 'newest':
            case 'latest':
                $query->latest('products.id');
                break;

            default:
                if ($request->filled('q')) {
                    $query->orderByDesc('search_relevance')->latest('products.id');
                } else {
                    $query->latest('products.id');
                }
                break;
        }

        $products = $query->paginate(12)->withQueryString();

        $filterCategoryIds = $selectedCategory
            ? $this->ancestorCategoryIds($selectedCategory)
            : [];

        $filtersQuery = Attribute::query()
            ->where('is_filterable', true)
            ->whereHas('categories', function ($q) use ($mode, $filterCategoryIds) {
                $q->where(function ($pivot) use ($mode) {
                    $pivot->where('category_attributes.applies_to', $mode)
                        ->orWhere('category_attributes.applies_to', 'both');
                });

                if ($filterCategoryIds) {
                    $q->whereIn('categories.id', $filterCategoryIds);
                }
            })
            ->with([
                'options' => fn ($q) => $q->orderBy('sort_order'),
                'group',
            ])
            ->orderBy('sort_order');

        $filters = $filtersQuery->get();

        return view('catalog.listing', [
            'mode' => $mode,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'products' => $products,
            'filters' => $filters,
            'brands' => $brands,
            'priceBoundMin' => $priceBoundMin,
            'priceBoundMax' => $priceBoundMax,
            'searchQuery' => $request->input('q', ''),
        ]);
    }

    private function selectedCategory(Request $request): ?Category
    {
        $catParam = $request->input('cat') ?: $request->input('category');
        $groupParam = $request->input('group');
        $itemParam = $request->input('item');

        $resolveNode = function (?string $value, ?int $parentId = null): ?Category {
            if (!$value) {
                return null;
            }

            $base = Category::where('is_active', true)
                ->where(function ($sub) use ($value) {
                    $sub->where('slug', $value)
                        ->orWhere('name', $value);
                    if (is_numeric($value)) {
                        $sub->orWhere('id', (int) $value);
                    }
                });

            if ($parentId !== null) {
                $scoped = (clone $base)->where('parent_id', $parentId)->first();
                if ($scoped) {
                    return $scoped;
                }
            }

            return $base->first();
        };

        $cat = $resolveNode($catParam);
        $group = $resolveNode($groupParam, $cat?->id);
        $item = $resolveNode($itemParam, $group?->id ?? $cat?->id);

        return $item ?? $group ?? $cat;
    }

    private function descendantCategoryIds(Category $category): array
    {
        $ids = [$category->id];

        if ($category->path) {
            return Category::where('is_active', true)
                ->where(function ($q) use ($category) {
                    $q->where('id', $category->id)
                        ->orWhere('path', 'like', rtrim($category->path, '/') . '/%');
                })
                ->pluck('id')
                ->all();
        }

        $children = Category::where('parent_id', $category->id)
            ->where('is_active', true)
            ->pluck('id');

        foreach ($children as $childId) {
            $child = Category::find($childId);

            if ($child) {
                $ids = array_merge($ids, $this->descendantCategoryIds($child));
            }
        }

        return array_values(array_unique($ids));
    }

    private function ancestorCategoryIds(Category $category): array
    {
        $ids = [$category->id];

        if ($category->path) {
            $pathIds = array_filter(explode('/', trim($category->path, '/')));

            return array_values(array_unique(array_merge(
                $ids,
                array_map('intval', $pathIds)
            )));
        }

        $parent = $category->parent;

        while ($parent) {
            $ids[] = $parent->id;
            $parent = $parent->parent;
        }

        return $ids;
    }


    private function loadProduct(string $slug, string $mode): array
    {
        $product = Product::published()
            ->with([
                'category.parent.parent',
                'brand',
                'unit',
                'seller.profile',
                'images',

                'variants' => function ($query) {
                    $query->where('is_active', true);
                },

                'variants.attributeValues.attribute',
                'variants.attributeValues.option',
                'variants.images',

                'priceTiers' => function ($query) {
                    $query->orderBy('min_qty');
                },

                'attributes.group',
                'attributes.options',
                'attributeValues.attribute',
                'attributeValues.option',

                'videos',
                'documents',
                'tags',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        // Intelligently adjust mode if product does not support requested mode
        $resolvedMode = $mode;
        if ($mode === 'retail' && $product->sale_type === 'wholesale') {
            $resolvedMode = 'wholesale';
        } elseif ($mode === 'trading' && $product->sale_type === 'retail') {
            $resolvedMode = 'retail';
        } elseif ($mode === 'trading') {
            $resolvedMode = 'wholesale';
        }

        return [$product, $resolvedMode];
    }

    public function showRetail(string $slug)
    {
        [$product, $resolvedMode] = $this->loadProduct($slug, 'retail');
        $reviewCtx = $this->buildReviewContext($product);

        return view('catalog.details', array_merge([
            'categories'      => $this->getCategories(),
            'product'         => $product,
            'mode'            => $resolvedMode,
            'similarProducts' => $this->similarProducts($product),
        ], $reviewCtx));
    }

    public function showTrading(string $slug)
    {
        [$product, $resolvedMode] = $this->loadProduct($slug, 'trading');
        $reviewCtx = $this->buildReviewContext($product);

        return view('catalog.details', array_merge([
            'categories'      => $this->getCategories(),
            'product'         => $product,
            'mode'            => $resolvedMode,
            'similarProducts' => $this->similarProducts($product),
        ], $reviewCtx));
    }

    /**
     * Build customer reviews, rating distribution, and authenticated user review eligibility.
     */
    private function buildReviewContext(Product $product): array
    {
        $approvedReviews = ProductReview::where('product_id', $product->id)
            ->approved()
            ->with('user:id,name')
            ->latest('id')
            ->get();

        $totalReviews = $approvedReviews->count();
        $avgRating = $totalReviews > 0 ? round($approvedReviews->avg('rating'), 1) : (float) $product->rating_avg;

        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $cnt = $approvedReviews->where('rating', $star)->count();
            $distribution[$star] = [
                'count'   => $cnt,
                'percent' => $totalReviews > 0 ? (int) round(($cnt / $totalReviews) * 100) : 0,
            ];
        }

        $userId = auth()->id();
        $existingReview = null;
        $hasDeliveredOrder = false;
        $canReview = false;

        if ($userId) {
            $existingReview = ProductReview::where('product_id', $product->id)
                ->where('user_id', $userId)
                ->first();

            $hasDeliveredOrder = $product->eligibleDeliveredOrderItemFor($userId) !== null;
            $canReview = $hasDeliveredOrder && $existingReview === null;
        }

        return [
            'reviews'           => $approvedReviews,
            'ratingSummary'     => [
                'avg'          => $avgRating,
                'count'        => $totalReviews,
                'distribution' => $distribution,
            ],
            'hasDeliveredOrder' => $hasDeliveredOrder,
            'canReview'         => $canReview,
            'existingReview'    => $existingReview,
        ];
    }

    /**
     * Fetch relevant similar products prioritized by subcategory, parent category, shared tags, and sale type.
     */
    private function similarProducts(Product $product, int $limit = 8)
    {
        $catId = (int) $product->category_id;
        $parentCatId = $product->category?->parent_id;
        $siblingCatIds = $parentCatId
            ? Category::where('parent_id', $parentCatId)->where('is_active', true)->pluck('id')->all()
            : [];
        $tagIds = $product->tags->pluck('id')->all();

        // Must match at least one meaningful relation (same subcategory, sibling category, or shared tag)
        if (!$catId && empty($siblingCatIds) && empty($tagIds)) {
            return collect();
        }

        $query = Product::published()
            ->where('id', '!=', $product->id)
            ->where(function ($q) {
                $q->where('track_stock', false)
                    ->orWhereHas('variants', function ($vq) {
                        $vq->where('is_active', true)
                            ->whereColumn('stock', '>', 'reserved_stock');
                    });
            })
            ->where(function ($rel) use ($catId, $siblingCatIds, $tagIds) {
                if ($catId) {
                    $rel->orWhere('category_id', $catId);
                }
                if (!empty($siblingCatIds)) {
                    $rel->orWhereIn('category_id', $siblingCatIds);
                }
                if (!empty($tagIds)) {
                    $rel->orWhereHas('tags', fn ($tq) => $tq->whereIn('tags.id', $tagIds));
                }
            })
            ->with([
                'category',
                'brand',
                'unit',
                'images',
                'variants' => fn ($q) => $q->where('is_active', true),
                'priceTiers' => fn ($q) => $q->orderBy('min_qty'),
            ]);

        $siblingSql = !empty($siblingCatIds) ? implode(',', array_map('intval', $siblingCatIds)) : '0';
        $tagSql = !empty($tagIds) ? implode(',', array_map('intval', $tagIds)) : '0';
        $saleTypeEsc = DB::connection()->getPdo()->quote($product->sale_type);

        $scoreSql = "(
            (CASE WHEN products.category_id = {$catId} THEN 400 ELSE 0 END) +
            (CASE WHEN products.category_id IN ({$siblingSql}) THEN 250 ELSE 0 END) +
            (CASE WHEN EXISTS (SELECT 1 FROM product_tag WHERE product_tag.product_id = products.id AND product_tag.tag_id IN ({$tagSql})) THEN 150 ELSE 0 END) +
            (CASE WHEN products.sale_type = {$saleTypeEsc} THEN 80 ELSE 0 END)
        )";

        return $query->selectRaw("products.*, {$scoreSql} as similarity_score")
            ->orderByDesc('similarity_score')
            ->orderByDesc('rating_avg')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Retrieve or cache searchable word vocabulary across products, categories, brands, and tags.
     */
    private function getSearchVocabulary(): array
    {
        return Cache::remember('trading_search_vocabulary_v3', 300, function () {
            $words = [];
            $addWords = function ($collection) use (&$words) {
                foreach ($collection as $text) {
                    if (!$text) continue;
                    $tokens = preg_split('/[^a-zA-Z0-9]+/', strtolower((string)$text), -1, PREG_SPLIT_NO_EMPTY);
                    foreach ($tokens as $token) {
                        if (strlen($token) >= 2 && !is_numeric($token)) {
                            $words[$token] = true;
                        }
                    }
                }
            };

            $addWords(Product::published()->pluck('title'));
            $addWords(Category::where('is_active', true)->pluck('name'));
            $addWords(Brand::where('is_active', true)->pluck('name'));
            $addWords(Tag::pluck('name'));

            return array_keys($words);
        });
    }

    /**
     * Dynamically expand search query to include phonetic, typo, prefix, and stem variations.
     */
    private function expandSearchTerms(string $search, array $vocab): array
    {
        $lower = strtolower(trim($search));
        if ($lower === '') return [];

        $queryWords = preg_split('/[^a-zA-Z0-9]+/', $lower, -1, PREG_SPLIT_NO_EMPTY);
        $terms = [$lower => ['weight' => 100, 'type' => 'exact']];

        foreach ($queryWords as $qw) {
            if (!isset($terms[$qw])) {
                $terms[$qw] = ['weight' => 90, 'type' => 'word'];
            }
        }

        $toExpand = array_unique(array_merge([$lower], $queryWords));

        foreach ($toExpand as $input) {
            $inLen = strlen($input);
            if ($inLen < 2) continue;
            $inFirst = $input[0];
            $inMeta = metaphone($input);
            $inSoundex = soundex($input);

            foreach ($vocab as $w) {
                $w = (string) $w;
                if ($w === $input || $w === '') continue;
                $wLen = strlen($w);
                $wFirst = $w[0];

                // Require matching first letter to prevent cross-word drift
                if ($inFirst !== $wFirst) continue;

                // 1. Prefix match (e.g. 'coc' -> 'coconut', 'ric' -> 'rice', 'basma' -> 'basmati', 'ele' -> 'electronics')
                if (str_starts_with($w, $input)) {
                    $weight = ($inLen >= 3) ? 90 : 80;
                    if (!isset($terms[$w]) || $terms[$w]['weight'] < $weight) {
                        $terms[$w] = ['weight' => $weight, 'type' => 'prefix'];
                    }
                    continue;
                }

                // 2. Stem/word within input (e.g. input is plural 'coconuts', stem in vocab is 'coconut')
                if ($inLen >= 4 && $wLen >= ($inLen - 2) && str_starts_with($input, $w) && $wLen >= 3) {
                    if (!isset($terms[$w]) || $terms[$w]['weight'] < 85) {
                        $terms[$w] = ['weight' => 85, 'type' => 'stem'];
                    }
                    continue;
                }

                // 3. Typo / Misspelling tolerance (only for terms with at least 4 characters)
                if ($inLen >= 4 && $wLen >= 4 && abs($inLen - $wLen) <= 2) {
                    $lev = levenshtein($input, $w);
                    similar_text($input, $w, $simPct);
                    $wMeta = metaphone($w);
                    $metaMatches = ($inMeta && $wMeta && (str_starts_with($wMeta, $inMeta) || str_starts_with($inMeta, $wMeta) || $wMeta === $inMeta));
                    $soundexMatches = ($inSoundex && soundex($w) === $inSoundex);

                    if ($lev <= 1) {
                        if (!isset($terms[$w]) || $terms[$w]['weight'] < 85) {
                            $terms[$w] = ['weight' => 85, 'type' => 'typo'];
                        }
                    } elseif ($lev <= 2 && ($metaMatches || $soundexMatches || $simPct >= 60)) {
                        if (!isset($terms[$w]) || $terms[$w]['weight'] < 80) {
                            $terms[$w] = ['weight' => 80, 'type' => 'fuzzy'];
                        }
                    } elseif ($lev <= 3 && $inLen >= 6 && $metaMatches && $simPct >= 50) {
                        // e.g. cocunn (6) vs coconut (7)
                        if (!isset($terms[$w]) || $terms[$w]['weight'] < 75) {
                            $terms[$w] = ['weight' => 75, 'type' => 'phonetic'];
                        }
                    }
                }
            }
        }

        return $terms;
    }

    /**
     * Build dynamic SQL score expression for ranking results by search priority.
     */
    private function buildSearchRelevanceSql(string $search, array $searchTerms, array $matchedCategoryIds): string
    {
        $lower = strtolower(trim($search));
        $pdo = DB::connection()->getPdo();
        $escExact = $pdo->quote($lower);
        $escPartial = $pdo->quote('%' . $lower . '%');
        $escWordBound = $pdo->quote('% ' . $lower . ' %');
        $escWordStart = $pdo->quote($lower . ' %');
        $escWordEnd = $pdo->quote('% ' . $lower);

        $catListSql = !empty($matchedCategoryIds) ? implode(',', array_map('intval', $matchedCategoryIds)) : '0';

        $scoreClauses = [
            "CASE WHEN LOWER(products.title) = {$escExact} THEN 1000 ELSE 0 END",
            "CASE WHEN LOWER(products.title) LIKE {$escWordBound} OR LOWER(products.title) LIKE {$escWordStart} OR LOWER(products.title) LIKE {$escWordEnd} THEN 800 ELSE 0 END",
            "CASE WHEN LOWER(products.title) LIKE {$escPartial} THEN 500 ELSE 0 END",
            "CASE WHEN products.category_id IN ({$catListSql}) THEN 300 ELSE 0 END",
        ];

        foreach ($searchTerms as $term => $meta) {
            if ($term === $lower) continue;
            $escT = $pdo->quote('%' . $term . '%');
            $weight = intval(300 * ($meta['weight'] / 100));
            $scoreClauses[] = "CASE WHEN LOWER(products.title) LIKE {$escT} THEN {$weight} ELSE 0 END";
        }

        return '(' . implode(' + ', $scoreClauses) . ')';
    }
}

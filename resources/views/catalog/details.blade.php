@extends('layouts.trading')

@php
    $noImg = asset('assets/images/no-image.avif');

    $resolveImg = function ($path) use ($noImg) {
        if (!$path) return $noImg;
        if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://', '//'])) return $path;
        $clean = ltrim($path, '/\\');
        if (file_exists(public_path($clean))) return asset($clean);
        if (file_exists(public_path('storage/' . $clean))) return asset('storage/' . $clean);
        return $noImg;
    };

    $title    = $product->title ?? $product->name ?? 'Product';
    $isRetail = ($mode === 'retail');
    $unit     = $product->unit?->name ?? 'pieces';

    /* ---------- Images ---------- */
    $allImages = $product->images
        ->sortBy([['is_primary', 'desc'], ['sort_order', 'asc'], ['id', 'asc']])
        ->values();

    $imageData = $allImages->map(fn ($img) => [
        'url'        => $resolveImg($img->path),
        'option_id'  => $img->attribute_option_id ? (int) $img->attribute_option_id : null,
        'variant_id' => $img->variant_id ? (int) $img->variant_id : null,
    ])->values()->all();

    $generalImages  = collect($imageData)->filter(fn ($i) => is_null($i['option_id']) && is_null($i['variant_id']));
    $fallbackImages = $generalImages->isNotEmpty()
        ? $generalImages->pluck('url')->unique()->values()->all()
        : (collect($imageData)->pluck('url')->unique()->values()->all() ?: [$noImg]);

    /* ---------- Variants & axes ---------- */
    $variants = $product->variants->where('is_active', true)->values();

    $axes = $variants
        ->flatMap(fn ($v) => $v->attributeValues)
        ->filter(fn ($val) => $val->attribute && $val->option)
        ->groupBy('attribute_id')
        ->map(fn ($rows) => [
            'attribute' => $rows->first()->attribute,
            'options'   => $rows->pluck('option')->unique('id')->sortBy('sort_order')->values(),
        ]);

    $colorAxis = $axes->first(fn ($a) =>
        strtolower($a['attribute']->name) === 'color' || $a['attribute']->input_type === 'color'
    );
    $colorAxisId = $colorAxis ? (int) $colorAxis['attribute']->id : null;

    $selectedVariant = $variants->firstWhere('is_default', true) ?? $variants->first();

    $selectedOptions = $selectedVariant
        ? $selectedVariant->attributeValues->pluck('attribute_option_id', 'attribute_id')
            ->mapWithKeys(fn ($o, $a) => [(string) $a => (int) $o])->all()
        : [];

    /* ---------- Qty & stock ---------- */
    $minQty      = $isRetail ? 1 : max(1, (int) ($product->min_order_qty ?? 1));
    $maxOrderQty = $product->max_order_qty ? (int) $product->max_order_qty : null;

    $availStock = $selectedVariant
        ? max(0, (int) $selectedVariant->stock - (int) ($selectedVariant->reserved_stock ?? 0))
        : (int) ($product->stock ?? 100);
    $isInStock = $product->track_stock ? ($availStock >= $minQty) : true;

    /* ---------- Tiers & retail price ---------- */
    $wholesaleTiers = $product->priceTiers->where('price_type', 'wholesale')->sortBy('min_qty')->values();

    $startPrice    = (float) ($selectedVariant?->price ?: ($product->min_price ?: 0));
    $startMrp      = (float) ($selectedVariant?->mrp ?: ($product->max_price ?: 0));
    $startDiscount = ($startMrp > $startPrice && $startMrp > 0)
        ? (int) round((($startMrp - $startPrice) / $startMrp) * 100) : 0;

    /* ---------- Initial gallery (Variant-Specific) ---------- */
    $initialImages = $selectedVariant
        ? $selectedVariant->variant_images->map(fn($img) => $resolveImg($img->path))->unique()->values()->all()
        : [];
    if (empty($initialImages)) {
        $selColor = $colorAxisId ? ($selectedOptions[(string) $colorAxisId] ?? null) : null;
        $initialImages = $selColor
            ? collect($imageData)->filter(fn ($i) => $i['option_id'] === (int) $selColor)->pluck('url')->unique()->values()->all()
            : [];
    }
    if (empty($initialImages)) $initialImages = $fallbackImages;

    /* ---------- JS payloads with Variant-Specific Images ---------- */
    $variantData = $variants->map(function ($v) use ($product, $resolveImg) {
        $vImgs = $v->variant_images->map(fn($img) => $resolveImg($img->path))->unique()->values()->all();
        if (empty($vImgs) && $v->image_url) {
            $vImgs = [$v->image_url];
        }
        return [
            'id'          => $v->id,
            'sku'         => $v->sku,
            'price'       => (float) ($v->price ?? 0),
            'mrp'         => (float) ($v->mrp ?? 0),
            'stock'       => max(0, (int) $v->stock - (int) ($v->reserved_stock ?? 0)),
            'track_stock' => (bool) $product->track_stock,
            'image'       => $v->image_url,
            'images'      => $vImgs,
            'options'     => $v->attributeValues->pluck('attribute_option_id', 'attribute_id')
                                ->mapWithKeys(fn ($o, $a) => [(string) $a => (int) $o])->all(),
        ];
    })->values()->all();

    $tiersData = $wholesaleTiers->map(fn ($t) => [
        'variant_id' => $t->variant_id ? (int) $t->variant_id : null,
        'min_qty'    => (float) $t->min_qty,
        'max_qty'    => $t->max_qty !== null ? (float) $t->max_qty : null,
        'price'      => (float) $t->price,
    ])->values()->all();

    /* ---------- Specs ---------- */
    $basicSpecs = array_filter([
        'Brand'            => $product->brand?->name,
        'Model / Item No'  => $product->model_no ?? null,
        'Category'         => $product->category?->full_path ?? $product->category?->name,
        'Measurement Unit' => $product->unit?->name,
        'Minimum Order'    => (!$isRetail && $product->min_order_qty) ? number_format($product->min_order_qty) . ' ' . $unit : ($product->min_order_qty > 1 ? number_format($product->min_order_qty) . ' ' . $unit : null),
        'Maximum Order'    => $product->max_order_qty ? number_format($product->max_order_qty) . ' ' . $unit : null,
        'Pack / Case Qty'  => $product->pack_qty ? number_format($product->pack_qty) . ' ' . $unit . ' / pack' : null,
        'Stock Status'     => $isInStock ? 'Available in Stock' : 'Out of Stock',
    ]);

    $specs = $product->attributeValues
        ->filter(fn ($pav) => $pav->attribute && !$pav->attribute->is_variant_axis)
        ->groupBy('attribute_id')
        ->map(fn ($rows) => [
            'name'  => $rows->first()->attribute->name,
            'value' => $rows->map->display_value->filter()->unique()->implode(', '),
        ])
        ->filter(fn ($s) => $s['value'] !== '')
        ->values();

    $hasRating = (int) ($product->rating_count ?? 0) > 0;

    $isWishlisted = auth()->check()
        ? \App\Models\Wishlist::where('user_id', auth()->id())
                               ->where('product_id', $product->id)
                               ->exists()
        : false;
@endphp

@section('title')
    {{ $title }} — CC Hub
@endsection

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@300;400;500;600;700&family=Manrope:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/cchub/ch-styles.css') }}">
<link rel="stylesheet" href="{{ asset('css/cchub/ch-product-list.css') }}">
<link rel="stylesheet" href="{{ asset('css/cchub/ch-product-details.css') }}">
<link rel="stylesheet" href="{{ asset('css/cchub/trading-product-list.css') }}">
<link rel="stylesheet" href="{{ asset('css/cchub/trading-product-details.css') }}">

<style>
    .pd-gallery-set[hidden] { display: none !important; }

    /* ---------- Customer Reviews & Ratings ---------- */
    .pd-extra-section {
        max-width: 1280px;
        margin: 28px auto 0;
        padding: 0 20px;
    }
    .pd-reviews-card {
        background: #fff;
        border: 1px solid #e3e9f2;
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 6px 20px rgba(7, 28, 51, 0.04);
    }
    .pd-reviews-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1px solid #eef2f6;
    }
    .pd-reviews-head h2 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: #0f2a4a;
    }
    .pd-reviews-grid {
        display: grid;
        grid-template-columns: minmax(240px, 320px) minmax(0, 1fr);
        gap: 28px;
        align-items: start;
    }
    .pd-rating-box {
        background: #f8fafc;
        border: 1px solid #e3e9f2;
        border-radius: 14px;
        padding: 18px;
    }
    .pd-rating-big {
        display: flex;
        align-items: baseline;
        gap: 8px;
        margin-bottom: 6px;
    }
    .pd-rating-big strong {
        font-size: 34px;
        line-height: 1;
        color: #0f2a4a;
    }
    .pd-rating-big span {
        font-size: 14px;
        color: #64748b;
    }
    .pd-stars-row {
        color: #f59e0b;
        font-size: 15px;
        display: flex;
        gap: 3px;
        margin-bottom: 6px;
    }
    .pd-rating-sub {
        font-size: 13px;
        color: #64748b;
        margin: 0 0 14px;
    }
    .pd-dist-row {
        display: grid;
        grid-template-columns: 54px 1fr 34px;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        color: #475569;
        margin-bottom: 6px;
    }
    .pd-dist-bar {
        height: 8px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }
    .pd-dist-fill {
        height: 100%;
        background: #f59e0b;
        border-radius: 999px;
        transition: width 0.3s ease;
    }
    .pd-review-form-box {
        background: #f8fafc;
        border: 1px solid #e3e9f2;
        border-radius: 14px;
        padding: 18px;
        margin-bottom: 20px;
    }
    .pd-review-form-box h3 {
        margin: 0 0 10px;
        font-size: 16px;
        font-weight: 700;
        color: #0f2a4a;
    }
    .pd-star-picker {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 12px;
    }
    .pd-star-btn {
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #cbd5e1;
        cursor: pointer;
        font-size: 16px;
        transition: all 0.15s ease;
    }
    .pd-star-btn.is-active,
    .pd-star-btn:hover {
        color: #f59e0b;
        border-color: #f59e0b;
        background: #fffbeb;
    }
    .pd-rf-field {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 14px;
        font-family: inherit;
        background: #fff;
        margin-bottom: 10px;
    }
    .pd-rf-field:focus {
        outline: none;
        border-color: #0f2a4a;
        box-shadow: 0 0 0 3px rgba(15, 42, 74, 0.1);
    }
    .pd-rf-submit {
        background: #0f2a4a;
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
    }
    .pd-rf-submit:disabled { opacity: 0.6; cursor: not-allowed; }
    .pd-rf-msg { font-size: 13px; margin-top: 8px; }
    .pd-rf-msg.is-err { color: #dc2626; }
    .pd-rf-msg.is-ok { color: #16a34a; }
    .pd-review-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .pd-review-item {
        border: 1px solid #e3e9f2;
        border-radius: 12px;
        padding: 16px;
        background: #fff;
    }
    .pd-review-item[hidden] { display: none !important; }
    .pd-review-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }
    .pd-review-author {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        font-weight: 600;
        color: #0f2a4a;
        font-size: 14px;
    }
    .pd-verified-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #dcfce7;
        color: #15803d;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
    }
    .pd-review-date {
        font-size: 12px;
        color: #64748b;
    }
    .pd-review-title {
        font-weight: 700;
        font-size: 14px;
        color: #1e293b;
        margin: 4px 0 6px;
    }
    .pd-review-body {
        font-size: 14px;
        line-height: 1.6;
        color: #334155;
        margin: 0;
    }
    /* ---------- Similar Products ---------- */
    .pd-similar-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        gap: 12px;
    }
    .pd-similar-head h2 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: #0f2a4a;
    }
    .pd-similar-nav {
        display: flex;
        gap: 8px;
    }
    .pd-sim-arrow {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #0f2a4a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .pd-sim-arrow:hover { background: #0f2a4a; color: #fff; }
    .pd-similar-track {
        display: grid;
        grid-auto-flow: column;
        grid-auto-columns: minmax(220px, 260px);
        gap: 16px;
        overflow-x: auto;
        scroll-behavior: smooth;
        padding-bottom: 10px;
        scrollbar-width: thin;
    }
    @media (max-width: 900px) {
        .pd-reviews-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .pd-extra-section { padding: 0 12px; }
        .pd-reviews-card { padding: 16px; }
        .pd-similar-track { grid-auto-columns: minmax(170px, 72vw); gap: 12px; }
    }

    /* ---------- Variant group card ---------- */
    .pd-prop-group {
        margin: 16px 0 0;
        padding: 16px 16px 18px;
        background: #f4f7fb;
        border: 1px solid #e3e9f2;
        border-radius: 14px;
    }
    .pd-prop-title {
        display: block;
        margin-bottom: 12px;
        font-size: 15px;
        font-weight: 600;
        color: #0f2a4a;
    }
    .pd-prop-options {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* ---------- Pill ---------- */
    .pd-prop-option {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        padding: 9px 18px 9px 14px;
        background: #fff;
        border: 1px solid #dde4ee;
        border-radius: 999px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        color: #0f2a4a;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .pd-prop-option input {
        margin: 0;
        width: 16px;
        height: 16px;
        accent-color: #2563eb;
        cursor: pointer;
        flex-shrink: 0;
    }
    .pd-prop-option span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
    }
    .pd-prop-option:hover { border-color: #93b4f5; }
    .pd-prop-option:has(input:checked) {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .15);
    }
    .pd-prop-option:has(input:disabled) {
        opacity: .45;
        cursor: not-allowed;
        background: #f1f5f9;
        border-style: dashed;
        box-shadow: none;
    }
    .pd-prop-option input:disabled { cursor: not-allowed; }
    .pd-swatch {
        display: inline-block;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        border: 1px solid rgba(0, 0, 0, .25);
        flex-shrink: 0;
    }

    /* ---------- Quantity ---------- */
    .pd-qty-row {
        display: flex;
        align-items: center;
        gap: 14px;
        margin: 20px 0 6px;
    }
    .pd-qty-label {
        font-size: 15px;
        font-weight: 600;
        color: #0f2a4a;
    }
    .cart-qty-control {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px;
        background: #f4f7fb;
        border: 1px solid #dde4ee;
        border-radius: 12px;
    }
    .cart-qty-btn {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        border: 1px solid #dde4ee;
        border-radius: 9px;
        color: #0f2a4a;
        font-size: 13px;
        cursor: pointer;
        transition: background .15s ease, border-color .15s ease;
    }
    .cart-qty-btn:hover { background: #eef3fb; border-color: #93b4f5; }
    .cart-qty-btn:active { background: #dbe6f7; }
    .cart-qty-number {
        min-width: 56px;
        width: 70px;
        text-align: center;
        font-size: 16px;
        font-weight: 600;
        color: #0f2a4a;
        background: transparent;
        border: 0;
        outline: 0;
        -moz-appearance: textfield;
    }
    .cart-qty-number::-webkit-outer-spin-button,
    .cart-qty-number::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

    /* ---------- Thumbs ---------- */
    .pd-thumb { cursor: pointer; }
    .pd-thumb.is-active { outline: 2px solid #2563eb; }
    .pd-thumb img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center;
        background: #fafbfc;
        border-radius: 10px;
    }

    /* ---------- Wholesale tier highlight + toast ---------- */
/* ---------- Wholesale tier boxes ---------- */
.pd-tier-prices {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin: 18px 0 8px;
    padding: 14px 0;
    border-top: 1px solid #e5e7eb;
    border-bottom: 1px solid #e5e7eb;
    max-width: 560px;
}
.pd-tier {
    padding: 12px 14px;
    border: 1px solid transparent;
    border-radius: 12px;
    background: transparent;
    transition: background .15s ease, border-color .15s ease;
}
.pd-tier-price {
    display: flex;
    align-items: flex-start;
    color: #0f172a;
    font-weight: 800;
    line-height: 1;
}
.pd-tier-currency { font-size: 22px; margin-top: 4px; margin-right: 2px; }
.pd-tier-whole    { font-size: 34px; letter-spacing: -.5px; }
.pd-tier-cents    { font-size: 13px; margin-top: 4px; margin-left: 2px; font-weight: 700; }
.pd-tier-qty {
    margin-top: 8px;
    font-size: 13px;
    font-weight: 500;
    color: #64748b;
}

/* active tier */
.pd-tier.is-active-tier {
    background: #fff7e6;
    border-color: #f3c43a;
}
.pd-tier.is-active-tier .pd-tier-qty {
    color: #d97706;
    font-weight: 700;
}    .pd-toast-msg {
        position: fixed; bottom: 24px; right: 24px;
        background: #0f172a; color: #fff;
        padding: 12px 20px; border-radius: 10px;
        display: none; align-items: center; gap: 10px;
        z-index: 9999; font-size: 14px;
    }

    /* ---------- Wishlist heart button ---------- */
    .pd-icon-wish { transition: transform .15s ease; }
    .pd-icon-wish i { transition: color .2s ease; }
    .pd-icon-wish:hover i { color: #e11d48; }
    .pd-icon-wish.is-wishlisted i { color: #e11d48; }
    .pd-icon-wish.is-wishlisted { animation: none; }
    @keyframes heartPop {
        0%   { transform: scale(1); }
        40%  { transform: scale(1.35); }
        70%  { transform: scale(0.9); }
        100% { transform: scale(1); }
    }
    .pd-icon-wish.heart-pop { animation: heartPop .35s ease forwards; }
</style>
@endpush

@section('body')
<main class="pd-main">
    <article class="pd-product" data-id="{{ $product->id }}">

        <nav class="pl-breadcrumb pd-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('trading') }}">Home</a><span aria-hidden="true">›</span>
            <a href="{{ $isRetail ? route('products.index') : route('trading.products.index') }}">
                {{ $isRetail ? 'Products' : 'Trading Products' }}
            </a>
            @if ($product->category)
                @php
                    $catChain = [];
                    for ($c = $product->category; $c; $c = $c->parent) array_unshift($catChain, $c);
                @endphp
                @foreach ($catChain as $cNode)
                    <span aria-hidden="true">›</span>
                    <a href="{{ $isRetail ? route('products.index', ['cat' => $cNode->slug]) : route('trading.products.index', ['cat' => $cNode->slug]) }}">{{ $cNode->name }}</a>
                @endforeach
            @endif
            <span aria-hidden="true">›</span>
            <span aria-current="page">{{ $title }}</span>
        </nav>

        <section class="pd-hero">

            {{-- GALLERY --}}
            <div class="pd-gallery">
                <div class="pd-gallery-set is-active" id="pdGallery">
                    <div class="pd-main-media">
                        <img class="pd-main-image" id="pdMainImage" src="{{ $initialImages[0] }}" alt="{{ $title }}"
                             onerror="this.onerror=null;this.src='{{ $noImg }}'">
                    </div>

                    <div class="pd-thumb-row">
                        <button type="button" class="pd-thumb-arrow pd-thumb-prev" aria-label="Scroll thumbnails left">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <div class="pd-thumbs" id="pdThumbs" aria-label="Product thumbnails">
                            @foreach ($initialImages as $index => $image)
                                <button type="button" class="pd-thumb {{ $index === 0 ? 'is-active' : '' }}"
                                        data-thumb-src="{{ $image }}" aria-label="Show image {{ $index + 1 }}">
                                    <img src="{{ $image }}" alt="" onerror="this.onerror=null;this.src='{{ $noImg }}'">
                                </button>
                            @endforeach
                        </div>
                        <button type="button" class="pd-thumb-arrow pd-thumb-next" aria-label="Scroll thumbnails right">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            {{-- INFO --}}
            <div class="pd-info">

                <div class="pd-info-top">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        @if ($product->brand)
                            <span class="pd-brand">{{ $product->brand->name }}</span>
                        @endif
                        @if ($product->sale_type === 'both')
                            <span class="badge" style="background:#e0f2fe;color:#0369a1;font-weight:600;font-size:11px;padding:3px 9px;border-radius:999px;">
                                <i class="fa-solid fa-cubes me-1"></i> Retail &amp; Wholesale
                            </span>
                        @elseif ($product->sale_type === 'wholesale')
                            <span class="badge" style="background:#fef3c7;color:#92400e;font-weight:600;font-size:11px;padding:3px 9px;border-radius:999px;">
                                <i class="fa-solid fa-boxes-stacked me-1"></i> Wholesale
                            </span>
                        @endif
                        @if ($product->is_assured)
                            <span class="badge" style="background:#dcfce7;color:#15803d;font-weight:600;font-size:11px;padding:3px 9px;border-radius:999px;">
                                <i class="fa-solid fa-shield-halved me-1"></i> Assured
                            </span>
                        @endif
                        @if ($product->is_featured)
                            <span class="badge" style="background:#fef9c3;color:#854d0e;font-weight:600;font-size:11px;padding:3px 9px;border-radius:999px;">
                                <i class="fa-solid fa-star me-1"></i> Featured
                            </span>
                        @endif
                    </div>
                    <div class="pd-info-actions">
                        <button type="button" class="pd-icon-btn" id="pdShareBtn" aria-label="Share product">
                            <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="pd-icon-btn pd-icon-wish {{ $isWishlisted ? 'is-wishlisted' : '' }}"
                                id="pdWishlistBtn"
                                data-wish="{{ $product->id }}"
                                aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                                title="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}">
                            <i class="{{ $isWishlisted ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <h1 class="pd-title">{{ $title }}</h1>

                @if ($product->offer_text)
                    <div style="margin:4px 0 10px;">
                        <span style="display:inline-flex;align-items:center;gap:6px;background:#ecfdf5;color:#047857;font-weight:700;font-size:12px;padding:4px 10px;border:1px dashed #059669;border-radius:6px;">
                            <i class="fa-solid fa-tag"></i> {{ $product->offer_text }}
                        </span>
                    </div>
                @endif

                @if ($product->short_description)
                    <p class="pd-specs">{{ $product->short_description }}</p>
                @endif

                @if ($hasRating)
                    <div class="pd-meta">
                        <span class="pd-rating-badge">{{ number_format($product->rating_avg, 1) }} <i class="fa-solid fa-star"></i></span>
                        <span class="pd-reviews">{{ number_format($product->rating_count) }} Ratings &amp; Reviews</span>
                    </div>
                @endif

                {{-- PRICE --}}
                @if ($isRetail)
                    <div class="pd-price-wrap">
                        <span class="pd-price" id="pdPrice">₹{{ number_format($startPrice, 2) }}</span>
                        <span class="pd-mrp" id="pdMrp" style="{{ $startMrp > $startPrice ? '' : 'display:none;' }}">₹{{ number_format($startMrp, 2) }}</span>
                        <span class="pd-discount" id="pdDiscount" style="{{ $startDiscount > 0 ? '' : 'display:none;' }}">{{ $startDiscount }}% off</span>
                    </div>
                @else
                    <div class="pd-price-wrap pd-tier-prices" id="pdTierPrices" aria-label="Quantity-based wholesale pricing"></div>
                @endif

                {{-- DUAL MODE CROSS-PURCHASING CALLOUT FOR 'BOTH' --}}
                @if ($product->sale_type === 'both')
                    @if ($isRetail)
                        <div style="margin:12px 0 8px;padding:10px 14px;background:#fffbeb;border:1px solid #fef08a;border-radius:10px;font-size:13px;color:#713f12;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                            <div>
                                <i class="fa-solid fa-boxes-stacked text-warning me-1"></i>
                                <strong>Wholesale Available:</strong> MOQ {{ number_format($product->min_order_qty ?? 1) }} {{ $unit }} with volume discounts.
                            </div>
                            <a href="{{ route('trading.products.show', $product->slug) }}" style="background:#ca8a04;color:#fff;font-weight:600;font-size:12px;padding:4px 10px;border-radius:6px;text-decoration:none;">
                                Wholesale Tiers &rarr;
                            </a>
                        </div>
                    @else
                        <div style="margin:12px 0 8px;padding:10px 14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;font-size:13px;color:#1e40af;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                            <div>
                                <i class="fa-solid fa-store text-primary me-1"></i>
                                <strong>Single Unit Purchase:</strong> Retail available at ₹{{ number_format($startPrice, 2) }} / {{ $product->unit?->name ?? 'piece' }}.
                            </div>
                            <a href="{{ route('products.show', $product->slug) }}" style="background:#2563eb;color:#fff;font-weight:600;font-size:12px;padding:4px 10px;border-radius:6px;text-decoration:none;">
                                Buy Single Unit &rarr;
                            </a>
                        </div>
                    @endif
                @endif

                {{-- QUANTITY (same position as static page) --}}
                <div class="pd-qty-row">
                    <span class="pd-qty-label">Quantity:</span>
                    <div class="cart-qty-control" role="group" aria-label="Select quantity">
                        <button type="button" class="cart-qty-btn btn-qty-minus" aria-label="Decrease quantity">
                            <i class="fa-solid fa-minus" aria-hidden="true"></i>
                        </button>
                        <input type="number" class="cart-qty-input cart-qty-number" id="pdQty"
                               min="{{ $minQty }}" @if($maxOrderQty) max="{{ $maxOrderQty }}" @endif
                               value="{{ $minQty }}" inputmode="numeric" aria-label="Item quantity">
                        <button type="button" class="cart-qty-btn btn-qty-plus" aria-label="Increase quantity">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                {{-- VARIANT GROUPS --}}
                @foreach ($axes as $attrId => $axis)
                    @php
                        $attributeName = $axis['attribute']->name;
                        $isColor = strtolower($attributeName) === 'color' || $axis['attribute']->input_type === 'color';
                    @endphp
                    <div class="pd-prop-group">
                        <span class="pd-prop-title">{{ $attributeName }}</span>
                        <div class="pd-prop-options" role="radiogroup" aria-label="{{ $attributeName }}"
                             @if ($isColor) data-gallery-sync="color" @endif>
                            @foreach ($axis['options'] as $option)
                                <label class="pd-prop-option">
                                    <input type="radio"
                                           name="pd-attribute-{{ $product->id }}-{{ $attrId }}"
                                           value="{{ $option->id }}"
                                           data-attribute-id="{{ $attrId }}"
                                           @checked((int) ($selectedOptions[(string) $attrId] ?? 0) === (int) $option->id)>
                                    <span>
                                        @if ($isColor && $option->color_hex)
                                            <i class="pd-swatch" style="background-color: {{ $option->color_hex }}" aria-hidden="true"></i>
                                        @endif
                                        {{ $option->label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <input type="hidden" id="selectedVariantId" value="{{ $selectedVariant?->id }}">

                {{-- STOCK --}}
                <p class="pl-stock {{ $isInStock ? 'is-in' : 'is-out' }}" id="pdStock">
                    @if ($isInStock)
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> In Stock
                    @else
                        <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i> Out of Stock
                    @endif
                </p>

                {{-- OFFER LINE --}}
                @if (!$isRetail)
                    <p class="pd-offer">
                        <i class="fa-solid fa-tags" aria-hidden="true"></i>
                        Wholesale pricing · MOQ {{ number_format($minQty) }} {{ $unit }} · Volume discounts apply
                    </p>
                @endif

                {{-- ACTIONS --}}
                <div class="pd-actions">
                    <button type="button" class="pd-btn pd-btn-cart" id="pdAddCart" data-cart="{{ $product->id }}" @disabled(!$isInStock)>
                        <i class="fa-solid fa-cart-shopping"></i> Add to Cart
                    </button>
                    <button type="button" class="pd-btn pd-btn-buy" id="pdBuyNow" @disabled(!$isInStock)>
                        <i class="fa-solid fa-bolt"></i> Buy Now
                    </button>
                </div>

                {{-- SPECS --}}
                <section class="pd-specs-card">
                    <header class="pd-section-head"><h2>Product Details</h2></header>
                    <div class="pd-spec-grid">
                        <div class="pd-spec-row">
                            <div class="pd-spec-key">SKU</div>
                            <div class="pd-spec-value" id="pdSku">{{ $selectedVariant?->sku ?? 'N/A' }}</div>
                        </div>
                        @foreach ($basicSpecs as $key => $value)
                            <div class="pd-spec-row">
                                <div class="pd-spec-key">{{ $key }}</div>
                                <div class="pd-spec-value">{{ $value }}</div>
                            </div>
                        @endforeach
                        @foreach ($specs as $spec)
                            <div class="pd-spec-row">
                                <div class="pd-spec-key">{{ $spec['name'] }}</div>
                                <div class="pd-spec-value">{{ $spec['value'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>

                @if ($product->description && $product->description !== $product->short_description)
                    <section class="pd-specs-card">
                        <header class="pd-section-head"><h2>Description</h2></header>
                        <div style="padding:16px 20px;line-height:1.7;font-size:14px;">{!! nl2br(e($product->description)) !!}</div>
                    </section>
                @endif

                {{-- CUSTOMER-FACING SELLER / STORE SECTION --}}
                @if ($product->seller)
                    @php
                        $storeName = $product->seller->profile?->store_name ?: $product->seller->name;
                        $storeInitial = strtoupper(substr($storeName, 0, 1));
                    @endphp
                    <section class="pd-specs-card" style="margin-top:16px;">
                        <header class="pd-section-head"><h2>Sold By</h2></header>
                        <div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <div style="width:40px;height:40px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;color:#334155;font-weight:700;font-size:15px;flex-shrink:0;">
                                    {{ $storeInitial }}
                                </div>
                                <div>
                                    <div style="font-weight:700;font-size:14px;color:#0f2a4a;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        {{ $storeName }}
                                        <span style="background:#dcfce7;color:#15803d;font-size:11px;padding:2px 7px;border-radius:999px;font-weight:600;">
                                            <i class="fa-solid fa-circle-check"></i> Verified Seller
                                        </span>
                                    </div>
                                    @if ($product->seller->profile?->city || $product->seller->profile?->state)
                                        <small style="color:#64748b;font-size:12px;"><i class="fa-solid fa-location-dot me-1"></i>{{ array_filter([$product->seller->profile?->city, $product->seller->profile?->state]) ? implode(', ', array_filter([$product->seller->profile?->city, $product->seller->profile?->state])) : '' }}</small>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('your-store') }}" style="font-size:13px;font-weight:600;color:#2563eb;text-decoration:none;">
                                Visit Store <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </section>
                @endif
            </div>
        </section>
    </article>

    {{-- ==================== 4. CUSTOMER REVIEWS & RATINGS ==================== --}}
    @php
        $revAvg   = $ratingSummary['avg'] ?? (float) $product->rating_avg;
        $revCount = $ratingSummary['count'] ?? (int) $product->rating_count;
        $revDist  = $ratingSummary['distribution'] ?? [];
        $reviews  = $reviews ?? collect();
        $similarProducts = $similarProducts ?? collect();
    @endphp
    <section class="pd-extra-section" id="pdReviews" aria-label="Customer Reviews">
        <div class="pd-reviews-card">
            <header class="pd-reviews-head">
                <h2>Customer Reviews &amp; Ratings</h2>
                <span class="pd-review-date" id="pdRevHeadCount">Based on {{ $revCount }} {{ \Illuminate\Support\Str::plural('review', $revCount) }}</span>
            </header>

            <div class="pd-reviews-grid">
                {{-- Left: Summary + Distribution --}}
                <aside class="pd-rating-box">
                    <div class="pd-rating-big">
                        <strong id="pdRevAvgNum">{{ number_format($revAvg, 1) }}</strong>
                        <span>/ 5</span>
                    </div>
                    <div class="pd-stars-row" id="pdRevAvgStars" aria-label="{{ number_format($revAvg, 1) }} out of 5 stars">
                        @for ($s = 1; $s <= 5; $s++)
                            <i class="{{ $revAvg >= $s ? 'fa-solid fa-star' : ($revAvg >= $s - 0.5 ? 'fa-solid fa-star-half-stroke' : 'fa-regular fa-star') }}" aria-hidden="true"></i>
                        @endfor
                    </div>
                    <p class="pd-rating-sub" id="pdRevSubCount">Based on {{ $revCount }} {{ \Illuminate\Support\Str::plural('review', $revCount) }}</p>

                    @for ($star = 5; $star >= 1; $star--)
                        @php
                            $row = $revDist[$star] ?? ['count' => 0, 'percent' => 0];
                        @endphp
                        <div class="pd-dist-row">
                            <span>{{ $star }} {{ $star === 1 ? 'star' : 'stars' }}</span>
                            <div class="pd-dist-bar"><div class="pd-dist-fill" style="width: {{ $row['percent'] }}%"></div></div>
                            <span style="text-align:right;">{{ $row['count'] }}</span>
                        </div>
                    @endfor
                </aside>

                {{-- Right: Eligibility / Form + Review List --}}
                <div>
                    @if (session('success'))
                        <div style="background:#dcfce7;color:#15803d;padding:10px 14px;border-radius:10px;margin-bottom:14px;font-size:13px;font-weight:600;">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if (isset($errors) && ($errors->has('review') || $errors->has('rating')))
                        <div style="background:#fee2e2;color:#b91c1c;padding:10px 14px;border-radius:10px;margin-bottom:14px;font-size:13px;font-weight:600;">
                            {{ $errors->first('review') ?: $errors->first('rating') }}
                        </div>
                    @endif

                    @guest
                        <div class="pd-review-form-box">
                            <h3>Write a Customer Review</h3>
                            <p style="margin:0 0 10px;font-size:14px;color:#475569;">Log in to review this product after purchasing and receiving your order.</p>
                            <a href="#login" class="pd-rf-submit" style="display:inline-block;text-decoration:none;">Log in to Review</a>
                        </div>
                    @elseif (!empty($canReview))
                        <div class="pd-review-form-box" id="pdReviewFormWrap">
                            <h3>Write Your Verified Review</h3>
                            <form id="pdReviewForm" method="POST" action="{{ route('products.reviews.store', $product) }}">
                                @csrf
                                <input type="hidden" name="rating" id="pdReviewRatingInput" value="5">
                                <div class="pd-star-picker" role="radiogroup" aria-label="Select rating">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <button type="button" class="pd-star-btn is-active" data-val="{{ $s }}" aria-label="{{ $s }} star{{ $s > 1 ? 's' : '' }}">
                                            <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        </button>
                                    @endfor
                                    <span id="pdStarText" style="font-size:13px;font-weight:600;color:#0f2a4a;margin-left:6px;">5 / 5</span>
                                </div>
                                <input type="text" name="title" class="pd-rf-field" maxlength="150" placeholder="Review title (optional)">
                                <textarea name="review" class="pd-rf-field" rows="3" minlength="5" maxlength="2000" required placeholder="Share your experience with this product..."></textarea>
                                <button type="submit" class="pd-rf-submit" id="pdReviewSubmitBtn">Submit Review</button>
                                <div class="pd-rf-msg" id="pdReviewMsg" hidden></div>
                            </form>
                        </div>
                    @elseif (!empty($existingReview))
                        <div class="pd-review-form-box" id="pdReviewEditWrap">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                                <h3 style="margin:0;">Your Verified Review</h3>
                                <button type="button" id="pdToggleEditReview" class="pd-rf-submit" style="padding:6px 14px;font-size:12px;">Edit Review</button>
                            </div>
                            <form id="pdReviewForm" method="POST" action="{{ route('products.reviews.update', [$product, $existingReview]) }}" hidden style="margin-top:12px;">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="rating" id="pdReviewRatingInput" value="{{ $existingReview->rating }}">
                                <div class="pd-star-picker" role="radiogroup" aria-label="Edit rating">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <button type="button" class="pd-star-btn {{ $s <= $existingReview->rating ? 'is-active' : '' }}" data-val="{{ $s }}" aria-label="{{ $s }} stars">
                                            <i class="fa-solid fa-star" aria-hidden="true"></i>
                                        </button>
                                    @endfor
                                    <span id="pdStarText" style="font-size:13px;font-weight:600;color:#0f2a4a;margin-left:6px;">{{ $existingReview->rating }} / 5</span>
                                </div>
                                <input type="text" name="title" class="pd-rf-field" maxlength="150" value="{{ $existingReview->title }}" placeholder="Review title (optional)">
                                <textarea name="review" class="pd-rf-field" rows="3" minlength="5" maxlength="2000" required>{{ $existingReview->review }}</textarea>
                                <button type="submit" class="pd-rf-submit" id="pdReviewSubmitBtn">Update Review</button>
                                <div class="pd-rf-msg" id="pdReviewMsg" hidden></div>
                            </form>
                        </div>
                    @else
                        <div class="pd-review-form-box">
                            <h3>Write a Customer Review</h3>
                            <p style="margin:0;font-size:14px;color:#475569;">Purchase this product and receive your order to share your review.</p>
                        </div>
                    @endif

                    <div class="pd-review-list" id="pdReviewList">
                        @forelse ($reviews as $idx => $rev)
                            <article class="pd-review-item" @if($idx >= 5) hidden data-extra-review="1" @endif>
                                <div class="pd-review-top">
                                    <div class="pd-review-author">
                                        <span>{{ $rev->user?->name ?? 'Verified Customer' }}</span>
                                        @if ($rev->is_verified_purchase)
                                            <span class="pd-verified-badge"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verified Purchase</span>
                                        @endif
                                    </div>
                                    <span class="pd-review-date">{{ $rev->created_at?->format('M d, Y') }}</span>
                                </div>
                                <div class="pd-stars-row" style="font-size:13px;margin-bottom:4px;" aria-label="{{ $rev->rating }} out of 5 stars">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <i class="{{ $s <= $rev->rating ? 'fa-solid fa-star' : 'fa-regular fa-star' }}" aria-hidden="true"></i>
                                    @endfor
                                </div>
                                @if ($rev->title)
                                    <h4 class="pd-review-title">{{ $rev->title }}</h4>
                                @endif
                                <p class="pd-review-body">{{ $rev->review }}</p>
                            </article>
                        @empty
                            <p id="pdNoReviewsMsg" style="color:#64748b;font-size:14px;margin:8px 0;">No customer reviews yet. Be the first verified buyer to review this product!</p>
                        @endforelse
                    </div>

                    @if ($reviews->count() > 5)
                        <div style="margin-top:14px;text-align:center;">
                            <button type="button" id="pdLoadMoreReviews" class="pd-rf-submit" style="background:#fff;color:#0f2a4a;border:1px solid #cbd5e1;">
                                Load More Reviews ({{ $reviews->count() - 5 }} more)
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== 5. SIMILAR PRODUCTS ==================== --}}
    @if ($similarProducts->isNotEmpty())
        <section class="pd-extra-section" id="pdSimilar" aria-label="Similar Products" style="margin-bottom:36px;">
            <div class="pd-reviews-card">
                <header class="pd-similar-head">
                    <h2>Similar Products</h2>
                    <div class="pd-similar-nav">
                        <button type="button" class="pd-sim-arrow" id="pdSimPrev" aria-label="Previous similar products">
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="pd-sim-arrow" id="pdSimNext" aria-label="Next similar products">
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </header>

                <div class="pd-similar-track" id="pdSimilarTrack">
                    @foreach ($similarProducts as $sim)
                        @php
                            $simVariants = $sim->variants->where('is_active', true);
                            $simVar = $simVariants->firstWhere('is_default', true) ?? $simVariants->first();
                            $simImgObj = $sim->images->firstWhere('is_primary', true) ?? $sim->images->first();
                            $simImgUrl = $simImgObj && $simImgObj->path
                                ? $resolveImg($simImgObj->path)
                                : ($simVar && $simVar->image_url ? $simVar->image_url : $noImg);
                            $simPrice = $simVar?->price ?: $sim->min_price;
                            $simMrp = $simVar?->mrp ?: $sim->max_price;
                            $simTiers = $sim->priceTiers->where('price_type', 'wholesale');
                            $simLow = $simTiers->min('price') ?? $simPrice;
                            $simHigh = $simTiers->max('price') ?? $simPrice;
                            $simAvail = $simVariants->sum(fn ($v) => max(0, (float) $v->stock - (float) $v->reserved_stock));
                            $simInStock = $sim->track_stock ? $simAvail > 0 : true;
                            $simUrl = ($sim->sale_type === 'wholesale' || (!$isRetail && $sim->sale_type === 'both'))
                                ? route('trading.products.show', $sim->slug)
                                : route('products.show', $sim->slug);
                        @endphp
                        <article class="pl-card" style="margin:0;">
                            <div class="pl-card-img-wrap">
                                <img src="{{ $simImgUrl }}" alt="{{ $sim->title }}" loading="lazy" />
                            </div>
                            <h3 class="pl-card-title">
                                <a href="{{ $simUrl }}">{{ $sim->title }}</a>
                            </h3>
                            <div class="pl-rating-row">
                                <span class="pl-rating-badge">{{ number_format((float) $sim->rating_avg, 1) }} <i class="fa-solid fa-star"></i></span>
                                <span class="pl-reviews">({{ number_format((int) $sim->rating_count) }})</span>
                            </div>
                            <div class="pl-price-row">
                                @if ($sim->sale_type === 'wholesale' || (!$isRetail && $sim->sale_type === 'both'))
                                    <span class="pl-price">₹{{ number_format((float) $simLow, 2) }}@if($simHigh && $simHigh != $simLow) - {{ number_format((float) $simHigh, 2) }}@endif</span>
                                    @if ($sim->min_order_qty)
                                        <span class="pl-moq">MOQ: {{ (int) $sim->min_order_qty }}</span>
                                    @endif
                                @else
                                    <span class="pl-price">₹{{ number_format((float) ($simPrice ?? $simLow), 2) }}</span>
                                    @if ($simMrp && $simPrice && $simMrp > $simPrice)
                                        <span class="pl-mrp">₹{{ number_format((float) $simMrp, 2) }}</span>
                                    @endif
                                @endif
                            </div>
                            <p class="pl-stock {{ $simInStock ? 'is-in' : 'is-out' }}">{{ $simInStock ? 'In Stock' : 'Out of Stock' }}</p>
                            <div class="pl-card-actions">
                                <a class="pl-btn-view" style="width:100%;text-align:center;" href="{{ $simUrl }}">View Product</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</main>

<div class="pd-toast-msg" id="pdToast"><i class="fa-solid fa-circle-check" style="color:#22c55e"></i><span id="pdToastText"></span></div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const variants       = @json($variantData);
    const imageData      = @json($imageData);
    const fallbackImages = @json($fallbackImages);
    const noImg          = @json($noImg);
    const isRetail       = @json($isRetail);
    const tiers          = @json($tiersData);
    const minimumQty     = @json($minQty);
    const maxOrderQty    = @json($maxOrderQty);
    const unitName       = @json($unit);

    const main = document.querySelector('.pd-product[data-id="{{ $product->id }}"]');
    if (!main) return;

    const mainImg   = main.querySelector('#pdMainImage');
    const thumbsEl  = main.querySelector('#pdThumbs');
    const tiersEl   = main.querySelector('#pdTierPrices');
    const priceEl   = main.querySelector('#pdPrice');
    const mrpEl     = main.querySelector('#pdMrp');
    const discEl    = main.querySelector('#pdDiscount');
    const stockEl   = main.querySelector('#pdStock');
    const idInput   = main.querySelector('#selectedVariantId');
    const skuEl     = main.querySelector('#pdSku');
    const cartBtn   = main.querySelector('#pdAddCart');
    const buyBtn    = main.querySelector('#pdBuyNow');
    const qtyEl     = main.querySelector('#pdQty');
    const qtyPlus   = main.querySelector('.btn-qty-plus');
    const qtyMinus  = main.querySelector('.btn-qty-minus');
    const toastEl   = document.getElementById('pdToast');
    const toastText = document.getElementById('pdToastText');
    const radios    = Array.from(main.querySelectorAll('.pd-prop-option input[data-attribute-id]'));
    const colorInputs = Array.from(main.querySelectorAll('[data-gallery-sync="color"] input[data-attribute-id]'));

    let currentGalleryKey = '';
    const fmt = n => Number(n).toLocaleString('en-IN');

    function showToast(msg) {
        if (!toastEl) return;
        toastText.textContent = msg;
        toastEl.style.display = 'flex';
        clearTimeout(toastEl._t);
        toastEl._t = setTimeout(() => toastEl.style.display = 'none', 3000);
    }

    /* ---------- selection ---------- */
    const defaultFallbackVariant = {
        id: {{ $selectedVariant?->id ?? 'null' }},
        sku: @json($selectedVariant?->sku ?? $product->model_no ?? 'N/A'),
        price: {{ (float) ($selectedVariant?->price ?: ($product->min_price ?: 0)) }},
        mrp: {{ (float) ($selectedVariant?->mrp ?: ($product->max_price ?: 0)) }},
        stock: {{ (int) ($selectedVariant?->stock ?? ($product->stock ?? 100)) }},
        track_stock: {{ $product->track_stock ? 'true' : 'false' }},
        options: {},
        images: @json($fallbackImages)
    };

    function getSelection() {
        const s = {};
        radios.forEach(r => { if (r.checked) s[String(r.dataset.attributeId)] = Number(r.value); });
        return s;
    }
    function matches(v, sel) {
        return Object.keys(sel).every(id => Number(v.options[id]) === Number(sel[id]));
    }
    function findVariant(sel) {
        if (!variants.length) return defaultFallbackVariant;
        if (!Object.keys(sel).length && variants.length === 1) return variants[0];
        return variants.find(v => matches(v, sel)) || null;
    }

    function updateAvailable(sel) {
        radios.forEach(r => {
            const aid = String(r.dataset.attributeId);
            const test = {};
            Object.keys(sel).forEach(k => { if (k !== aid) test[k] = sel[k]; });
            test[aid] = Number(r.value);
            r.disabled = !variants.some(v => matches(v, test));
        });
    }

    /* ---------- gallery (Variant-specific & Option-sync) ---------- */
    function renderGallery(images) {
        if (!images.length) images = [noImg];
        const key = JSON.stringify(images);
        if (key === currentGalleryKey) return;
        currentGalleryKey = key;

        mainImg.removeAttribute('srcset');
        mainImg.src = images[0];
        thumbsEl.innerHTML = '';

        images.forEach((src, i) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pd-thumb' + (i === 0 ? ' is-active' : '');
            btn.dataset.thumbSrc = src;
            btn.setAttribute('aria-label', 'Show image ' + (i + 1));
            const im = document.createElement('img');
            im.src = src; im.alt = '';
            im.onerror = function () { this.onerror = null; this.src = noImg; };
            btn.appendChild(im);
            thumbsEl.appendChild(btn);
        });
    }

    function showGallery(variant) {
        let images = [];
        // 1. Variant's own resolved specific images
        if (variant && variant.images && variant.images.length) {
            images = variant.images;
        }
        // 2. Color radio option matching from product gallery
        if (!images.length) {
            const checked = colorInputs.find(r => r.checked);
            const colorId = checked ? Number(checked.value) : null;
            if (colorId) {
                images = imageData.filter(i => i.option_id === colorId).map(i => i.url);
            }
        }
        // 3. Variant ID matching from product gallery
        if (!images.length && variant) {
            images = imageData.filter(i => i.variant_id === variant.id).map(i => i.url);
        }
        // 4. Fallback to general gallery images
        if (!images.length) {
            images = fallbackImages;
        }

        renderGallery(Array.from(new Set(images)));
    }

    /* ---------- tiers (wholesale) ---------- */
    function tiersFor(variant) {
        const own = variant ? tiers.filter(t => t.variant_id === variant.id) : [];
        if (own.length) return own.slice().sort((a, b) => a.min_qty - b.min_qty);
        const unassigned = tiers.filter(t => !t.variant_id);
        if (unassigned.length) return unassigned.slice().sort((a, b) => a.min_qty - b.min_qty);
        return tiers.slice().sort((a, b) => a.min_qty - b.min_qty);
    }

    function renderTiers(variant, qty) {
        if (!tiersEl) return;
        const list = tiersFor(variant);
        const active = list.filter(t => t.min_qty <= qty).pop() || list[0];

        tiersEl.innerHTML = list.map(t => {
            const parts = Number(t.price).toFixed(2).split('.');
            const label = t.max_qty ? fmt(t.min_qty) + '-' + fmt(t.max_qty) : '≥' + fmt(t.min_qty);
            return '<div class="pd-tier' + (t === active ? ' is-active-tier' : '') + '">' +
                '<div class="pd-tier-price"><span class="pd-tier-currency">₹</span>' +
                '<span class="pd-tier-whole">' + fmt(parts[0]) + '</span>' +
                '<sup class="pd-tier-cents">' + parts[1] + '</sup></div>' +
                '<div class="pd-tier-qty">' + label + ' ' + unitName + '</div></div>';
        }).join('');
    }

    function updateRetailPrice(variant) {
        const v = variant || defaultFallbackVariant;
        if (!priceEl || !v) return;
        const f = n => '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        priceEl.textContent = f(v.price);
        if (mrpEl && discEl) {
            const show = v.mrp > v.price;
            mrpEl.style.display = discEl.style.display = show ? '' : 'none';
            if (show) {
                mrpEl.textContent = f(v.mrp);
                discEl.textContent = Math.round(((v.mrp - v.price) / v.mrp) * 100) + '% off';
            }
        }
    }

    /* ---------- stock / qty ---------- */
    function maxAllowed(variant) {
        const v = variant || defaultFallbackVariant;
        let max = 999999;
        if (maxOrderQty) max = maxOrderQty;
        if (v && v.track_stock) max = Math.min(max, v.stock);
        return max;
    }

    function updateStock(variant) {
        const v = variant || defaultFallbackVariant;
        const ok = v ? (!v.track_stock || v.stock >= minimumQty) : false;
        stockEl.className = 'pl-stock ' + (ok ? 'is-in' : 'is-out');
        stockEl.innerHTML = ok
            ? '<i class="fa-solid fa-circle-check" aria-hidden="true"></i> In Stock'
            : '<i class="fa-solid fa-circle-xmark" aria-hidden="true"></i> Out of Stock';
        if (cartBtn) cartBtn.disabled = !ok;
        if (buyBtn)  buyBtn.disabled  = !ok;
    }

    function clampQty(variant) {
        let q = parseInt(qtyEl.value, 10);
        if (isNaN(q) || q < minimumQty) q = minimumQty;
        const max = maxAllowed(variant);
        if (q > max) { q = Math.max(minimumQty, max); showToast('Maximum available quantity is ' + max); }
        qtyEl.value = q;
        return q;
    }

    function refreshPricing() {
        const variant = findVariant(getSelection());
        const q = clampQty(variant);
        if (isRetail) updateRetailPrice(variant); else renderTiers(variant, q);
    }

    /* ---------- master update ---------- */
    function updateProduct() {
        const sel = getSelection();
        updateAvailable(sel);
        const variant = findVariant(sel);

        idInput.value = variant ? variant.id : '';
        if (skuEl) skuEl.textContent = variant?.sku || 'N/A';

        updateStock(variant);
        showGallery(variant);
        refreshPricing();
    }

    radios.forEach(r => r.addEventListener('change', function (e) {
        const aid = String(e.target.dataset.attributeId);
        const oid = Number(e.target.value);

        if (!findVariant(getSelection())) {
            const alt = variants.find(v => Number(v.options[aid]) === oid);
            if (alt) {
                radios.forEach(x => {
                    const xa = String(x.dataset.attributeId);
                    if (xa !== aid && Number(alt.options[xa]) === Number(x.value)) x.checked = true;
                });
            }
        }
        updateProduct();
    }));

    /* ---------- thumbs & arrows ---------- */
    main.addEventListener('click', function (e) {
        const thumb = e.target.closest('.pd-thumb');
        if (thumb && main.contains(thumb)) {
            const src = thumb.dataset.thumbSrc;
            if (!src) return;
            mainImg.removeAttribute('srcset');
            mainImg.src = src;
            thumbsEl.querySelectorAll('.pd-thumb').forEach(t => t.classList.toggle('is-active', t === thumb));
            return;
        }
        const arrow = e.target.closest('.pd-thumb-arrow');
        if (arrow && main.contains(arrow)) {
            const dir = arrow.classList.contains('pd-thumb-next') ? 1 : -1;
            thumbsEl.scrollBy({ left: dir * Math.max(160, thumbsEl.clientWidth * 0.7), behavior: 'smooth' });
        }
    });

    /* ---------- quantity ---------- */
    qtyPlus  && qtyPlus.addEventListener('click',  () => { qtyEl.value = (parseInt(qtyEl.value, 10) || minimumQty) + 1; refreshPricing(); });
    qtyMinus && qtyMinus.addEventListener('click', () => { qtyEl.value = (parseInt(qtyEl.value, 10) || minimumQty) - 1; refreshPricing(); });
    qtyEl.addEventListener('input',  () => {
        const variant = findVariant(getSelection());
        const q = parseInt(qtyEl.value, 10);
        if (!isNaN(q) && !isRetail) renderTiers(variant, q);
    });
    qtyEl.addEventListener('change', refreshPricing);
    qtyEl.addEventListener('blur',   refreshPricing);

    /* ---------- cart / buy / share ---------- */
    window.pdSelection = function () {
        const variant = findVariant(getSelection());
        return {
            product_id: {{ $product->id }},
            variant_id: variant ? variant.id : (idInput.value ? Number(idInput.value) : null),
            sku: variant ? variant.sku : null,
            qty: parseInt(qtyEl.value, 10) || minimumQty,
            mode: isRetail ? 'retail' : 'wholesale'
        };
    };

    cartBtn && cartBtn.addEventListener('click', function () {
        const p = window.pdSelection();
        if (!p.variant_id && variants.length) {
            showToast('Please select all product options.');
            return;
        }
        if (p.qty <= 0) {
            showToast('Please choose a valid quantity.');
            return;
        }

        cartBtn.disabled = true;
        const originalText = cartBtn.innerHTML;
        cartBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Adding...';

        fetch('{{ route('cart.add') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                product_id: p.product_id,
                variant_id: p.variant_id,
                qty: p.qty,
                mode: p.mode
            })
        })
        .then(res => res.json())
        .then(data => {
            cartBtn.disabled = false;
            cartBtn.innerHTML = originalText;
            if (data.success) {
                showToast(data.message || 'Added to cart successfully!');
                document.querySelectorAll('.cart-badge').forEach(b => b.textContent = data.cart_count);
            } else {
                showToast(data.message || 'Could not add to cart.');
            }
        })
        .catch(err => {
            cartBtn.disabled = false;
            cartBtn.innerHTML = originalText;
            showToast('Something went wrong. Please try again.');
        });
    });

    buyBtn && buyBtn.addEventListener('click', function () {
        const p = window.pdSelection();
        if (!p.variant_id && variants.length) {
            showToast('Please select all product options.');
            return;
        }
        if (p.qty <= 0) {
            showToast('Please choose a valid quantity.');
            return;
        }

        buyBtn.disabled = true;
        const originalText = buyBtn.innerHTML;
        buyBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';

        fetch('{{ route('cart.buyNow') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                product_id: p.product_id,
                variant_id: p.variant_id,
                qty: p.qty,
                mode: p.mode
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            } else {
                buyBtn.disabled = false;
                buyBtn.innerHTML = originalText;
                showToast(data.message || 'Could not proceed to checkout.');
            }
        })
        .catch(err => {
            buyBtn.disabled = false;
            buyBtn.innerHTML = originalText;
            showToast('Something went wrong. Please try again.');
        });
    });

    const shareBtn = document.getElementById('pdShareBtn');
    shareBtn && shareBtn.addEventListener('click', function () {
        if (navigator.share) navigator.share({ title: document.title, url: location.href }).catch(() => {});
        else if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(() => showToast('Product link copied!'));
    });

    updateProduct();

    /* ---------- Reviews & Similar Products JS ---------- */
    const revForm = document.getElementById('pdReviewForm');
    if (revForm) {
        const starBtns = Array.from(revForm.querySelectorAll('.pd-star-btn'));
        const ratingIn = document.getElementById('pdReviewRatingInput');
        const starTxt  = document.getElementById('pdStarText');
        const msgEl    = document.getElementById('pdReviewMsg');
        const subBtn   = document.getElementById('pdReviewSubmitBtn');

        starBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const val = Number(btn.dataset.val);
                ratingIn.value = val;
                starTxt.textContent = `${val} / 5`;
                starBtns.forEach(b => b.classList.toggle('is-active', Number(b.dataset.val) <= val));
            });
        });

        revForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (msgEl) { msgEl.hidden = true; msgEl.className = 'pd-rf-msg'; }
            if (subBtn) subBtn.disabled = true;

            fetch(revForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(revForm)
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const errMsg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Could not submit review.');
                    throw new Error(errMsg);
                }
                return data;
            })
            .then(data => {
                showToast(data.message || 'Review saved!');
                setTimeout(() => window.location.reload(), 650);
            })
            .catch(err => {
                if (msgEl) {
                    msgEl.textContent = err.message;
                    msgEl.className = 'pd-rf-msg is-err';
                    msgEl.hidden = false;
                }
                if (subBtn) subBtn.disabled = false;
            });
        });
    }

    const editToggleBtn = document.getElementById('pdToggleEditReview');
    if (editToggleBtn && revForm) {
        editToggleBtn.addEventListener('click', () => {
            revForm.hidden = !revForm.hidden;
            editToggleBtn.textContent = revForm.hidden ? 'Edit Review' : 'Cancel';
        });
    }

    const loadMoreBtn = document.getElementById('pdLoadMoreReviews');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', () => {
            document.querySelectorAll('#pdReviewList [data-extra-review]').forEach(el => { el.hidden = false; });
            loadMoreBtn.remove();
        });
    }

    const simTrack = document.getElementById('pdSimilarTrack');
    document.getElementById('pdSimPrev')?.addEventListener('click', () => {
        simTrack?.scrollBy({ left: -280, behavior: 'smooth' });
    });
    document.getElementById('pdSimNext')?.addEventListener('click', () => {
        simTrack?.scrollBy({ left: 280, behavior: 'smooth' });
    });
});
window.pdToast = showToast;
</script>
@endpush
@extends('layouts.admin')

@section('body')
<div class="page-inner">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Edit Product: {{ $product->title }}</h3>
            <p class="text-muted mb-0">Update pricing, sale type, status, and catalog properties.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('products.show', $product->slug) }}" target="_blank" class="btn btn-outline-info btn-round">
                <i class="fa fa-eye me-1"></i> View on Frontend
            </a>
            <a href="{{ route('admin.products.index') }}" class="btn btn-light btn-round">
                <i class="fa fa-arrow-left me-1"></i> Back to Products
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php
        $variant = $product->defaultVariant;
        $price = $variant?->price ?: $product->min_price;
        $mrp = $variant?->mrp ?: $product->max_price;
        $stock = $variant?->stock ?? 100;
        $firstImg = $product->images->first()?->path;
        $curImg = $firstImg ? asset($firstImg) : asset('assets/images/no-image.avif');
        if (str_starts_with($firstImg ?? '', 'http')) {
            $curImg = $firstImg;
        }
    @endphp

    <form method="POST" action="{{ route('admin.products.update', $product->slug) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row">
            {{-- Left column: Basic info & Pricing --}}
            <div class="col-md-8">
                <div class="card card-round mb-3">
                    <div class="card-header"><h5 class="card-title mb-0">Basic Information</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Product Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $product->title) }}" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Slug</label>
                                <input type="text" name="slug" class="form-control" value="{{ old('slug', $product->slug) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Model / Item No</label>
                                <input type="text" name="model_no" class="form-control" value="{{ old('model_no', $product->model_no) }}">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold mb-0">Category</label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-quick-category" title="Create a new category without leaving this form">
                                        <i class="fa fa-plus-circle me-1"></i>New
                                    </button>
                                </div>
                                <select name="category_id" class="form-select js-searchable-select" data-placeholder="Search category by name...">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                            {{ $cat->full_path }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold mb-0">Brand</label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-quick-brand" title="Create a new brand and assign it to the selected category">
                                        <i class="fa fa-plus-circle me-1"></i>New
                                    </button>
                                </div>
                                <select name="brand_id" class="form-select js-searchable-select" data-placeholder="Search brand...">
                                    <option value="">Generic / Unbranded</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>
                                            {{ $brand->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (!empty($hasInvalidBrand))
                                    <div class="alert alert-warning py-1 px-2 mt-1 mb-0 small">
                                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                        Current brand <strong>{{ $product->brand?->name }}</strong> is inactive or not assigned to this category. Choose a valid brand or update brand categories.
                                    </div>
                                @endif
                                <div id="adminBrandHint" class="form-text text-muted">
                                    {{ $product->category_id ? ($brands->count() . ' brand(s) available for the selected category.') : 'Select a category first to view assigned brands.' }}
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold mb-0">Unit <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-quick-unit" title="Create a new measurement unit">
                                        <i class="fa fa-plus-circle me-1"></i>New
                                    </button>
                                </div>
                                <select name="unit_id" class="form-select js-searchable-select" data-placeholder="Search unit..." required>
                                    @foreach($units as $unit)
                                        <option value="{{ $unit->id }}" {{ old('unit_id', $product->unit_id) == $unit->id ? 'selected' : '' }}>
                                            {{ $unit->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Short Description / Subtitle</label>
                            <input type="text" name="short_description" class="form-control" value="{{ old('short_description', $product->short_description) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Full Description</label>
                            <textarea name="description" rows="5" class="form-control">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </div>

                @include('admin.products.partials.category-attributes-section')

                {{-- Pricing & Stock Card --}}
                <div class="card card-round mb-3">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="card-title mb-0">Pricing &amp; Stock</h5>
                            <small class="text-muted">Choose whether all variants share one price or each variant has its own price.</small>
                        </div>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Pricing Mode">
                            <input type="radio" class="btn-check" name="pricing_mode" id="pmCommon" value="common" {{ old('pricing_mode', $pricingMode ?? 'common') === 'common' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary" for="pmCommon">Same price for all variants</label>
                            <input type="radio" class="btn-check" name="pricing_mode" id="pmVariant" value="variant" {{ old('pricing_mode', $pricingMode ?? 'common') === 'variant' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary" for="pmVariant">Different price per variant</label>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="variantPricingHint" class="alert alert-info py-2 px-3 small mb-3" {{ old('pricing_mode', $pricingMode ?? 'common') === 'variant' ? '' : 'hidden' }}>
                            <i class="fa fa-info-circle me-1"></i>
                            <strong>Variant-Specific Pricing Active:</strong> Edit Selling Price, MRP, and (for Wholesale) Volume Tiers directly on each variant row below.
                        </div>
                        <div class="row" id="commonPricingSection" {{ old('pricing_mode', $pricingMode ?? 'common') === 'variant' ? 'hidden' : '' }}>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Selling Price (₹) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="price" class="form-control" value="{{ old('price', $price) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">MRP (₹)</label>
                                <input type="number" step="0.01" name="mrp" class="form-control" value="{{ old('mrp', $mrp) }}">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Default Stock Quantity</label>
                                <input type="number" name="stock" class="form-control" value="{{ old('stock', $stock) }}">
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label fw-bold">Offer / Discount Badge Text</label>
                                <input type="text" name="offer_text" class="form-control" value="{{ old('offer_text', $product->offer_text) }}">
                            </div>
                        </div>
                    </div>
                </div>

                @if($product->variants->count() > 1 || $product->variants->first()?->attributeValues?->isNotEmpty() || !empty($product->variants->first()?->options))
                    {{-- Product Variants & Variant-Specific Images Card --}}
                    <div class="card card-round mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title mb-0"><i class="fas fa-cubes me-2 text-primary"></i>Product Variants &amp; Variant Images</h5>
                                <small class="text-muted">Manage SKU, individual variant prices, stock, and upload/replace variant-specific images.</small>
                            </div>
                            <span class="badge badge-primary rounded-pill">{{ $product->variants->count() }} Variants</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 24%;">Attributes</th>
                                            <th style="width: 18%;">SKU</th>
                                            <th class="vp-col" style="width: 13%;">Price (₹)</th>
                                            <th class="vp-col" style="width: 13%;">MRP (₹)</th>
                                            <th style="width: 12%;">Stock</th>
                                            <th class="vp-ws-col text-center" style="width: 10%;">Tiers</th>
                                            <th style="width: 10%;" class="text-center">Remove</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($product->variants as $v)
                                            @php
                                                $vTiers = ($variantTiersMap ?? collect())->get($v->id, collect());
                                            @endphp
                                            <tr>
                                                <td>
                                                    @if($v->attributeValues->isNotEmpty())
                                                        <div class="d-flex flex-wrap gap-1">
                                                            @foreach($v->attributeValues as $av)
                                                                <span class="badge badge-light border text-dark">
                                                                    {{ $av->attribute?->name }}: {{ $av->option?->label ?? $av->option?->value }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @elseif(!empty($v->options))
                                                        <div class="d-flex flex-wrap gap-1">
                                                            @foreach($v->options as $optKey => $optVal)
                                                                <span class="badge badge-light border text-dark">
                                                                    {{ ucfirst($optKey) }}: {{ $optVal }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-muted small">Standard Variant</span>
                                                    @endif
                                                    @if($v->is_default)
                                                        <span class="badge badge-primary mt-1 d-inline-block" style="font-size: 0.7rem;">Default</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <input type="text" name="variants[{{ $v->id }}][sku]" class="form-control form-control-sm" value="{{ old('variants.'.$v->id.'.sku', $v->sku) }}" placeholder="SKU">
                                                </td>
                                                <td class="vp-col">
                                                    <input type="number" step="0.01" min="0" name="variants[{{ $v->id }}][price]" class="form-control form-control-sm" value="{{ old('variants.'.$v->id.'.price', $v->price) }}" placeholder="Price">
                                                </td>
                                                <td class="vp-col">
                                                    <input type="number" step="0.01" min="0" name="variants[{{ $v->id }}][mrp]" class="form-control form-control-sm" value="{{ old('variants.'.$v->id.'.mrp', $v->mrp) }}" placeholder="MRP">
                                                </td>
                                                <td>
                                                    <input type="number" step="1" min="0" name="variants[{{ $v->id }}][stock]" class="form-control form-control-sm" value="{{ old('variants.'.$v->id.'.stock', (int) $v->stock) }}" placeholder="Qty">
                                                </td>
                                                <td class="vp-ws-col text-center">
                                                    <button type="button" class="btn btn-xs btn-outline-warning btn-toggle-ex-tiers" data-vid="{{ $v->id }}">
                                                        Tiers ({{ $vTiers->count() }})
                                                    </button>
                                                </td>
                                                <td class="text-center">
                                                    @if(!$v->is_default)
                                                        <input type="checkbox" name="remove_variant_ids[]" value="{{ $v->id }}" class="form-check-input" title="Remove variant on save">
                                                    @else
                                                        <span class="text-muted small">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr id="exTiersRow_{{ $v->id }}" class="bg-light vp-ws-col" hidden>
                                                <td colspan="7" class="p-2">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <small class="fw-bold text-warning-emphasis">Wholesale Tiers for {{ $v->sku }}</small>
                                                        <button type="button" class="btn btn-xs btn-outline-primary btn-add-vt-row" data-prefix="variant_tiers[{{ $v->id }}]">+ Add Tier</button>
                                                    </div>
                                                    <div class="vt-rows-wrap">
                                                        @foreach($vTiers as $tIdx => $vt)
                                                            <div class="d-flex gap-2 align-items-center mb-1 vt-row">
                                                                <input type="hidden" name="variant_tiers[{{ $v->id }}][{{ $tIdx }}][id]" value="{{ $vt->id }}">
                                                                <input type="number" min="1" step="1" name="variant_tiers[{{ $v->id }}][{{ $tIdx }}][min_qty]" class="form-control form-control-sm" value="{{ (int) $vt->min_qty }}" placeholder="Min Qty" style="width:110px">
                                                                <input type="number" min="1" step="1" name="variant_tiers[{{ $v->id }}][{{ $tIdx }}][max_qty]" class="form-control form-control-sm" value="{{ $vt->max_qty !== null ? (int) $vt->max_qty : '' }}" placeholder="Max Qty (∞)" style="width:120px">
                                                                <input type="number" min="0" step="0.01" name="variant_tiers[{{ $v->id }}][{{ $tIdx }}][price]" class="form-control form-control-sm" value="{{ $vt->price }}" placeholder="Price (₹)" style="width:120px">
                                                                <button type="button" class="btn btn-xs btn-outline-danger btn-del-vt-row">&times;</button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Variant-Specific & Colour-Grouped Images + Add Variants --}}
                <div class="card card-round mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0"><i class="fas fa-images text-primary me-2"></i>Variant Images &amp; Colour Galleries</h5>
                            <small class="text-muted">Variants sharing the same colour share one image gallery across all sizes.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddNewVariant">
                            <i class="fa fa-plus me-1"></i> Add Variant
                        </button>
                    </div>
                    <div class="card-body">
                        @if(!empty($colorGroups))
                            <h6 class="fw-bold mb-2">Existing Colour Galleries</h6>
                            @foreach($colorGroups as $optId => $group)
                                @php
                                    $cOpt = $group['option'];
                                    $cLabel = $cOpt?->label ?? $cOpt?->value ?? ('Colour #' . $optId);
                                    $cHex = $cOpt?->color_hex;
                                    $cImgs = $group['images'];
                                    $sizeLabels = $group['variants']->map(function ($gv) {
                                        $nonColor = $gv->attributeValues->filter(fn ($av) => $av->attribute && $av->attribute->input_type !== 'color' && strtolower($av->attribute->name) !== 'color')
                                            ->map(fn ($av) => $av->option?->label ?? $av->option?->value)
                                            ->filter()->implode(' / ');
                                        return $nonColor ?: ($gv->sku ?: 'Variant #' . $gv->id);
                                    })->implode(', ');
                                @endphp
                                <div class="border rounded p-3 mb-3 adm-uploader-box" data-primary-radio="color_primary_choice_{{ $optId }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <strong>
                                                @if($cHex)
                                                    <span class="adm-color-swatch me-1" style="background: {{ $cHex }};"></span>
                                                @endif
                                                {{ $cLabel }}
                                            </strong>
                                            <small class="text-muted d-block">Shared by: {{ $sizeLabels }}</small>
                                        </div>
                                        <span class="badge bg-light text-dark border">{{ $cImgs->count() }} existing</span>
                                    </div>

                                    @if($cImgs->isNotEmpty())
                                        <div class="adm-img-grid adm-existing-grid mb-2">
                                            @foreach($cImgs as $img)
                                                @php
                                                    $imgUrl = str_starts_with($img->path, 'http') ? $img->path : asset($img->path);
                                                @endphp
                                                <div class="adm-img-card {{ $img->is_primary ? 'is-primary' : '' }}">
                                                    @if($img->is_primary)
                                                        <span class="adm-img-badge">Primary</span>
                                                    @endif
                                                    <img src="{{ $imgUrl }}" alt="{{ $cLabel }}" onerror="this.src='{{ asset('assets/images/no-image.avif') }}'">
                                                    <div class="adm-img-actions">
                                                        <label class="mb-0 d-flex align-items-center gap-1" style="cursor:pointer;">
                                                            <input type="radio" name="color_primary[{{ $optId }}]" class="adm-existing-primary-radio" value="{{ $img->id }}" {{ $img->is_primary ? 'checked' : '' }}>
                                                            <span>Main</span>
                                                        </label>
                                                        <label class="mb-0 d-flex align-items-center gap-1 text-danger" style="cursor:pointer;" title="Mark to remove on save">
                                                            <input type="checkbox" name="remove_image_ids[]" class="adm-remove-existing-chk" value="{{ $img->id }}">
                                                            <span>Del</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <input type="hidden" name="color_primary_new_index[{{ $optId }}]" class="adm-primary-new-index" value="">
                                    <input type="file" name="color_images[{{ $optId }}][]" class="d-none adm-file-input" accept="image/*" multiple>
                                    <div class="adm-dropzone">
                                        <i class="fa fa-cloud-upload-alt text-primary me-1"></i>
                                        <span class="small fw-semibold">Click or drop additional {{ $cLabel }} images here</span>
                                    </div>
                                    <div class="adm-img-grid adm-new-preview-grid"></div>
                                </div>
                            @endforeach
                        @endif

                        @php
                            $showNonColor = $nonColorVariants->filter(fn ($nv) => !$nv->is_default || $nonColorVariants->count() > 1);
                        @endphp
                        @if($showNonColor->isNotEmpty())
                            <h6 class="fw-bold mb-2">Other Variant Images</h6>
                            @foreach($showNonColor as $nv)
                                @php
                                    $nvImgs = $nv->images->sortBy([['is_primary', 'desc'], ['sort_order', 'asc'], ['id', 'asc']])->values();
                                    $nvTitle = $nv->attributeValues->map(fn ($av) => ($av->attribute?->name ?? '') . ': ' . ($av->option?->label ?? $av->option?->value ?? ''))->filter()->implode(', ') ?: ($nv->sku ?: 'Variant #' . $nv->id);
                                @endphp
                                <div class="border rounded p-3 mb-3 adm-uploader-box" data-primary-radio="var_primary_choice_{{ $nv->id }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong>{{ $nvTitle }}</strong>
                                        <span class="badge bg-light text-dark border">{{ $nvImgs->count() }} existing</span>
                                    </div>
                                    @if($nvImgs->isNotEmpty())
                                        <div class="adm-img-grid adm-existing-grid mb-2">
                                            @foreach($nvImgs as $img)
                                                @php $imgUrl = str_starts_with($img->path, 'http') ? $img->path : asset($img->path); @endphp
                                                <div class="adm-img-card {{ $img->is_primary ? 'is-primary' : '' }}">
                                                    @if($img->is_primary)
                                                        <span class="adm-img-badge">Primary</span>
                                                    @endif
                                                    <img src="{{ $imgUrl }}" alt="" onerror="this.src='{{ asset('assets/images/no-image.avif') }}'">
                                                    <div class="adm-img-actions">
                                                        <label class="mb-0 d-flex align-items-center gap-1" style="cursor:pointer;">
                                                            <input type="radio" name="variant_primary[{{ $nv->id }}]" class="adm-existing-primary-radio" value="{{ $img->id }}" {{ $img->is_primary ? 'checked' : '' }}>
                                                            <span>Main</span>
                                                        </label>
                                                        <label class="mb-0 d-flex align-items-center gap-1 text-danger" style="cursor:pointer;">
                                                            <input type="checkbox" name="remove_image_ids[]" class="adm-remove-existing-chk" value="{{ $img->id }}">
                                                            <span>Del</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    <input type="hidden" name="variant_primary_new_index[{{ $nv->id }}]" class="adm-primary-new-index" value="">
                                    <input type="file" name="variant_multi_images[{{ $nv->id }}][]" class="d-none adm-file-input" accept="image/*" multiple>
                                    <div class="adm-dropzone">
                                        <i class="fa fa-cloud-upload-alt text-primary me-1"></i>
                                        <span class="small fw-semibold">Click or drop images for {{ $nvTitle }}</span>
                                    </div>
                                    <div class="adm-img-grid adm-new-preview-grid"></div>
                                </div>
                            @endforeach
                        @endif

                        {{-- Add new variants dynamically --}}
                        <div class="table-responsive mt-2">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Add Colour</th>
                                        <th>Size</th>
                                        <th>SKU</th>
                                        <th class="vp-col" style="width:110px">Price (₹)</th>
                                        <th class="vp-col" style="width:110px">MRP (₹)</th>
                                        <th style="width:90px">Stock</th>
                                        <th class="vp-ws-col text-center" style="width:70px">Tiers</th>
                                        <th style="width:45px"></th>
                                    </tr>
                                </thead>
                                <tbody id="newVariantsTbody"></tbody>
                            </table>
                        </div>
                        <div id="dynamicColorGalleries" class="mt-3"></div>
                    </div>
                </div>

                {{-- Wholesale / Trading Specifications Card --}}
                <div class="card card-round mb-3" id="wholesaleCard">
                    <div class="card-header bg-warning bg-opacity-10 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0 text-warning-emphasis"><i class="fas fa-boxes me-2"></i>Wholesale &amp; Bulk Trading Specifications</h5>
                            <small class="text-muted">Required when sale type is Wholesale or Both. Controls ordering limits and packaging.</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="retailNotice" class="alert alert-info py-2 px-3 small d-none mb-3">
                            <i class="fa fa-info-circle me-1"></i> <strong>Retail Mode:</strong> Wholesale MOQ, Max Qty, and Volume Tiers are optional for retail-only products. They apply whenever Sale Type is Wholesale or Both.
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Minimum Order Quantity (MOQ)</label>
                                <div class="input-group">
                                    <input type="number" min="1" step="1" name="min_order_qty" class="form-control" value="{{ old('min_order_qty', $product->min_order_qty) }}" placeholder="e.g. 10">
                                    <span class="input-group-text text-muted">units</span>
                                </div>
                                <small class="text-muted">Minimum units a buyer must order.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Maximum Order Quantity</label>
                                <div class="input-group">
                                    <input type="number" min="1" step="1" name="max_order_qty" class="form-control" value="{{ old('max_order_qty', $product->max_order_qty) }}" placeholder="e.g. 1000">
                                    <span class="input-group-text text-muted">units</span>
                                </div>
                                <small class="text-muted">Leave empty for no upper limit.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Pack / Case Quantity</label>
                                <div class="input-group">
                                    <input type="number" min="1" step="1" name="pack_qty" class="form-control" value="{{ old('pack_qty', $product->pack_qty) }}" placeholder="e.g. 1">
                                    <span class="input-group-text text-muted">per pack</span>
                                </div>
                                <small class="text-muted">Items per master carton / pack.</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Wholesale Volume Price Tiers Card --}}
                <div class="card card-round mb-3" id="tiersCard">
                    <div class="card-header bg-primary bg-opacity-10 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0 text-primary"><i class="fas fa-layer-group me-2"></i>Wholesale Volume Price Tiers</h5>
                            <small class="text-muted">Discounted unit rates unlocked when purchasing bulk quantities. Saved in <code>product_price_tiers</code>.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary btn-round" id="btnAddTier">
                            <i class="fa fa-plus me-1"></i> Add Tier
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" id="tiersTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 28%;">Min Qty <span class="text-danger">*</span></th>
                                        <th style="width: 28%;">Max Qty <small class="text-muted">(Leave empty for &infin;)</small></th>
                                        <th style="width: 34%;">Price Per Unit (₹) <span class="text-danger">*</span></th>
                                        <th style="width: 10%;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $oldTiers = old('tiers');
                                        $dbTiers = $commonTiers ?? ($product->priceTiers ? $product->priceTiers->where('price_type', 'wholesale')->sortBy('min_qty')->values() : collect());
                                    @endphp

                                    @if(is_array($oldTiers) && count($oldTiers) > 0)
                                        @foreach($oldTiers as $idx => $t)
                                            <tr class="tier-row">
                                                <td>
                                                    <input type="hidden" name="tiers[{{ $idx }}][id]" value="{{ $t['id'] ?? '' }}">
                                                    <input type="number" min="1" step="1" name="tiers[{{ $idx }}][min_qty]" class="form-control" value="{{ $t['min_qty'] ?? '' }}" placeholder="e.g. 10">
                                                </td>
                                                <td>
                                                    <input type="number" min="1" step="1" name="tiers[{{ $idx }}][max_qty]" class="form-control" value="{{ $t['max_qty'] ?? '' }}" placeholder="e.g. 49">
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <span class="input-group-text">₹</span>
                                                        <input type="number" min="0" step="0.01" name="tiers[{{ $idx }}][price]" class="form-control" value="{{ $t['price'] ?? '' }}" placeholder="e.g. 3850.00">
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-sm btn-danger btn-remove-tier" title="Remove tier">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @elseif($dbTiers->count() > 0)
                                        @foreach($dbTiers as $idx => $tier)
                                            <tr class="tier-row">
                                                <td>
                                                    <input type="hidden" name="tiers[{{ $idx }}][id]" value="{{ $tier->id }}">
                                                    <input type="number" min="1" step="1" name="tiers[{{ $idx }}][min_qty]" class="form-control" value="{{ $tier->min_qty }}" placeholder="e.g. 10">
                                                </td>
                                                <td>
                                                    <input type="number" min="1" step="1" name="tiers[{{ $idx }}][max_qty]" class="form-control" value="{{ $tier->max_qty }}" placeholder="e.g. 49">
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <span class="input-group-text">₹</span>
                                                        <input type="number" min="0" step="0.01" name="tiers[{{ $idx }}][price]" class="form-control" value="{{ $tier->price }}" placeholder="e.g. 3850.00">
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-sm btn-danger btn-remove-tier" title="Remove tier">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr class="tier-row">
                                            <td>
                                                <input type="hidden" name="tiers[0][id]" value="">
                                                <input type="number" min="1" step="1" name="tiers[0][min_qty]" class="form-control" placeholder="e.g. 10">
                                            </td>
                                            <td>
                                                <input type="number" min="1" step="1" name="tiers[0][max_qty]" class="form-control" placeholder="e.g. 49">
                                            </td>
                                            <td>
                                                <div class="input-group">
                                                    <span class="input-group-text">₹</span>
                                                    <input type="number" min="0" step="0.01" name="tiers[0][price]" class="form-control" placeholder="e.g. 3850.00">
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-danger btn-remove-tier" title="Remove tier">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <small class="text-muted"><i class="fa fa-info-circle me-1"></i> Tiers should have non-overlapping ranges (e.g. 10–49, 50–99, 100+). Leave Max Qty blank for open-ended top tier.</small>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddTierBottom">
                                <i class="fa fa-plus me-1"></i> Add Another Tier
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right column: Organization, Media & Status --}}
            <div class="col-md-4">
                {{-- Seller Assignment --}}
                <div class="card card-round mb-3">
                    <div class="card-header"><h5 class="card-title mb-0">Seller / Vendor Assignment</h5></div>
                    <div class="card-body">
                        <label class="form-label fw-bold">Assigned Seller</label>
                        <select name="user_id" class="form-select js-searchable-select" data-placeholder="Search seller by name or email...">
                            <option value="">Admin / In-House Store</option>
                            @foreach($sellers as $s)
                                <option value="{{ $s->id }}" {{ old('user_id', $product->user_id) == $s->id ? 'selected' : '' }}>
                                    {{ $s->name }} ({{ $s->email }}) [{{ ucfirst($s->role?->name ?? 'member') }}]
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">Assign product ownership to a seller or manage as in-house.</small>
                    </div>
                </div>

                {{-- Type & Status --}}
                <div class="card card-round mb-3">
                    <div class="card-header"><h5 class="card-title mb-0">Trading Configuration</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Sale Type <span class="text-danger">*</span></label>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="sale_type" id="typeWholesale" value="wholesale" {{ old('sale_type', $product->sale_type) === 'wholesale' ? 'checked' : '' }}>
                                <label class="form-check-label" for="typeWholesale">
                                    <strong class="text-warning">Wholesale / Trading Hub</strong>
                                    <small class="d-block text-muted">Bulk trading, MOQ &amp; volume tiers</small>
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="sale_type" id="typeRetail" value="retail" {{ old('sale_type', $product->sale_type) === 'retail' ? 'checked' : '' }}>
                                <label class="form-check-label" for="typeRetail">
                                    <strong class="text-primary">Retail / Marketplace</strong>
                                    <small class="d-block text-muted">Standard e-commerce single purchase</small>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="sale_type" id="typeBoth" value="both" {{ old('sale_type', $product->sale_type) === 'both' ? 'checked' : '' }}>
                                <label class="form-check-label" for="typeBoth">
                                    <strong class="text-info">Both (Retail &amp; Wholesale)</strong>
                                    <small class="d-block text-muted">Available across both portals</small>
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" {{ old('status', $product->status) === 'active' ? 'selected' : '' }}>Active (Published)</option>
                                <option value="pending" {{ old('status', $product->status) === 'pending' ? 'selected' : '' }}>Pending Review</option>
                                <option value="draft" {{ old('status', $product->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="rejected" {{ old('status', $product->status) === 'rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeatured" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="isFeatured">
                                <i class="fas fa-star text-warning me-1"></i> Featured Product
                            </label>
                            <small class="text-muted d-block">Shows in Marketplace carousel / Featured picks</small>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_assured" value="1" id="isAssured" {{ old('is_assured', $product->is_assured) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="isAssured">
                                <i class="fas fa-check-shield text-success me-1"></i> IBNCC Assured
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Product Gallery Images --}}
                <div class="card card-round mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Product Gallery Images</h5>
                        <span class="badge bg-light text-dark border">{{ ($generalImages ?? collect())->count() }} image(s)</span>
                    </div>
                    <div class="card-body adm-uploader-box" data-primary-radio="general_primary_choice">
                        @if(($generalImages ?? collect())->isNotEmpty())
                            <div class="adm-img-grid adm-existing-grid mb-3">
                                @foreach($generalImages as $img)
                                    @php
                                        $imgUrl = str_starts_with($img->path, 'http') ? $img->path : asset($img->path);
                                    @endphp
                                    <div class="adm-img-card {{ $img->is_primary ? 'is-primary' : '' }}">
                                        @if($img->is_primary)
                                            <span class="adm-img-badge">Primary</span>
                                        @endif
                                        <img src="{{ $imgUrl }}" alt="{{ $product->title }}" onerror="this.src='{{ asset('assets/images/no-image.avif') }}'">
                                        <div class="adm-img-actions">
                                            <label class="mb-0 d-flex align-items-center gap-1" style="cursor:pointer;">
                                                <input type="radio" name="primary_image_id" class="adm-existing-primary-radio" value="{{ $img->id }}" {{ $img->is_primary ? 'checked' : '' }}>
                                                <span>Main</span>
                                            </label>
                                            <label class="mb-0 d-flex align-items-center gap-1 text-danger" style="cursor:pointer;" title="Mark to remove on save">
                                                <input type="checkbox" name="remove_image_ids[]" class="adm-remove-existing-chk" value="{{ $img->id }}">
                                                <span>Del</span>
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <input type="hidden" name="primary_new_index" class="adm-primary-new-index" value="">
                        <input type="file" name="gallery_images[]" class="d-none adm-file-input" accept="image/*" multiple>
                        <div class="adm-dropzone">
                            <i class="fa fa-images fa-lg text-primary mb-1 d-block"></i>
                            <div class="small fw-bold">Click or drag &amp; drop additional images</div>
                            <small class="text-muted">Existing images are preserved unless marked Del.</small>
                        </div>
                        <div class="adm-img-grid adm-new-preview-grid"></div>

                        <div class="text-center my-2 text-muted fw-bold small">OR</div>
                        <div class="mb-0">
                            <label class="form-label small">Image URL (Fallback)</label>
                            <input type="url" name="image_url" class="form-control form-control-sm" value="{{ old('image_url', str_starts_with($firstImg ?? '', 'http') ? $firstImg : '') }}" placeholder="https://images.unsplash.com/...">
                        </div>
                    </div>
                </div>

                <div class="card card-round">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100 btn-round mb-2">
                            <i class="fa fa-save me-1"></i> Update Product
                        </button>
                        <a href="{{ route('admin.products.index') }}" class="btn btn-light w-100 btn-round">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@include('admin.products.partials.quick-color-modal')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let tierIndex = {{ (is_array(old('tiers')) ? count(old('tiers')) : (isset($dbTiers) ? $dbTiers->count() : 1)) + 10 }};

    function addTierRow() {
        const tbody = document.querySelector('#tiersTable tbody');
        if (!tbody) return;
        const tr = document.createElement('tr');
        tr.className = 'tier-row';
        tr.innerHTML = `
            <td>
                <input type="hidden" name="tiers[${tierIndex}][id]" value="">
                <input type="number" min="1" step="1" name="tiers[${tierIndex}][min_qty]" class="form-control" placeholder="e.g. 10">
            </td>
            <td>
                <input type="number" min="1" step="1" name="tiers[${tierIndex}][max_qty]" class="form-control" placeholder="e.g. 49">
            </td>
            <td>
                <div class="input-group">
                    <span class="input-group-text">₹</span>
                    <input type="number" min="0" step="0.01" name="tiers[${tierIndex}][price]" class="form-control" placeholder="e.g. 3850.00">
                </div>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-danger btn-remove-tier" title="Remove tier">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        tierIndex++;
    }

    const btnTop = document.getElementById('btnAddTier');
    const btnBottom = document.getElementById('btnAddTierBottom');
    if (btnTop) btnTop.addEventListener('click', addTierRow);
    if (btnBottom) btnBottom.addEventListener('click', addTierRow);

    document.getElementById('tiersTable')?.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remove-tier');
        if (btn) {
            const rows = document.querySelectorAll('#tiersTable tbody .tier-row');
            if (rows.length > 1) {
                btn.closest('tr').remove();
            } else {
                const tr = btn.closest('tr');
                tr.querySelectorAll('input').forEach(input => input.value = '');
            }
        }
    });

});
</script>
@include('admin.products.partials.brand-category-script')
@include('admin.products.partials.image-gallery-script')
@include('admin.products.partials.variant-color-galleries-script')
@include('admin.products.partials.quick-create-modals')
@endpush

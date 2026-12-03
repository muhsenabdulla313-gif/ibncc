@extends('layouts.admin')

@section('body')
<div class="container-fluid cat-page">
  <div class="page-inner">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
      <div>
        <h3 class="fw-bold mb-1">Product Catalog</h3>
        <p class="text-muted mb-0">Categories, attributes, units and brands — everything sellers pick from.</p>
      </div>
      <button type="button" class="btn btn-primary" id="catAddBtn"><i class="fa fa-plus"></i> Add <span id="catAddLabel">category</span></button>
    </div>

    <div id="catAlert"></div>

    <div class="card">
      <div class="card-header">
        <ul class="nav nav-pills" id="catTabs">
          <li class="nav-item"><a class="nav-link active" href="#" data-entity="categories">Categories</a></li>
          <li class="nav-item"><a class="nav-link" href="#" data-entity="attributes">Attributes</a></li>
          <li class="nav-item"><a class="nav-link" href="#" data-entity="attribute-groups">Attribute groups</a></li>
          <li class="nav-item"><a class="nav-link" href="#" data-entity="units">Units</a></li>
          <li class="nav-item"><a class="nav-link" href="{{ route('admin.brands.index') }}">Brands</a></li>
        </ul>
      </div>
      <div class="card-body">
        <input type="search" id="catSearch" class="form-control mb-3" style="max-width:320px" placeholder="Search…">
        <div class="table-responsive">
          <table class="table table-hover align-middle cat-table">
            <thead><tr id="catHead"></tr></thead>
            <tbody id="catBody"><tr><td class="text-center text-muted py-4">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ONE modal used for every entity (add + edit) --}}
<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" id="catForm" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="catModalTitle">Add</h5>
        <button type="button" class="btn-close" data-cat-close aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="catErrors"></div>
        <div class="row g-3" id="catFields"></div>
        <div id="catExtra"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-cat-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="catSaveBtn">Save</button>
      </div>
    </form>
  </div>
</div>

{{-- Quick New Attribute modal (opened from beside Attribute dropdown in Category form) --}}
<div class="modal fade" id="quickAttrModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" id="quickAttrForm" novalidate>
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-plus-circle text-primary me-1"></i> New Attribute</h5>
        <button type="button" class="btn-close" data-qattr-close aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="quickAttrErrors"></div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="qa_name">Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="qa_name" name="name" required placeholder="e.g. Spice Level, Pack Size">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="qa_input_type">Input type <span class="text-danger">*</span></label>
            <select class="form-select" id="qa_input_type" name="input_type">
              <option value="text">text</option>
              <option value="textarea">textarea</option>
              <option value="number">number</option>
              <option value="select">select</option>
              <option value="multiselect">multiselect</option>
              <option value="boolean">boolean</option>
              <option value="color">color</option>
              <option value="date">date</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="qa_group">Group</label>
            <select class="form-select js-searchable-select" id="qa_group" name="attribute_group_id" data-placeholder="Search group…"></select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="qa_unit">Unit (for numbers)</label>
            <select class="form-select js-searchable-select" id="qa_unit" name="unit_id" data-placeholder="Search unit…"></select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="qa_slug">Slug</label>
            <input type="text" class="form-control" id="qa_slug" name="slug" placeholder="Auto-generated if blank">
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="qa_filterable" name="is_filterable"><label class="form-check-label" for="qa_filterable">Filterable</label></div>
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="qa_searchable" name="is_searchable"><label class="form-check-label" for="qa_searchable">Searchable</label></div>
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="qa_comparable" name="is_comparable"><label class="form-check-label" for="qa_comparable">Comparable</label></div>
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="qa_variant" name="is_variant_axis"><label class="form-check-label" for="qa_variant">Variant option (Size / Colour)</label></div>
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="qa_visible" name="is_visible" checked><label class="form-check-label" for="qa_visible">Visible on product page</label></div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="qa_sort">Sort order</label>
            <input type="number" class="form-control" id="qa_sort" name="sort_order" value="0" min="0">
          </div>
        </div>
        <div id="qaOptionsWrap" class="cat-extra-box mt-3" hidden>
          <h6 class="mb-1">Attribute Options</h6>
          <p class="small text-muted">The choices sellers can pick (sizes, colours, materials…). Colour hex is optional.</p>
          <div class="cat-extra-row cat-opt cat-extra-head"><span>Label</span><span>Value</span><span>Colour</span><span>Order</span><span></span></div>
          <div id="qaOptRows"></div>
          <button type="button" class="btn btn-sm btn-outline-primary" id="qaOptAdd"><i class="fa fa-plus"></i> Add option</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="qaOptBulk">Paste many</button>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-qattr-close>Cancel</button>
        <button type="submit" class="btn btn-primary" id="quickAttrSaveBtn">Save Attribute</button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('styles')
<style>
  .cat-table td .cat-indent{display:inline-block}
  .cat-extra-box{border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-top:16px}
  .cat-extra-row{display:grid;gap:8px;align-items:center;margin-bottom:8px}
  .cat-extra-row.cat-attr{grid-template-columns:2.4fr 70px 1fr 1fr 1fr 70px 34px}
  .a-attr-wrap{display:flex;gap:6px;align-items:center;min-width:0}
  .a-attr-wrap .select2-container{flex:1;min-width:0}
  #quickAttrModal{z-index:1062}
  .cat-extra-row.cat-opt{grid-template-columns:2fr 1.5fr 110px 70px 34px}
  .cat-extra-head{font-size:.75rem;text-transform:uppercase;color:#6b7280}
  .cat-thumb{width:38px;height:38px;border-radius:8px;object-fit:cover;border:1px solid #e5e7eb}
  .cat-thumb-empty{width:38px;height:38px;border-radius:8px;background:#f3f4f6;color:#9ca3af;display:inline-flex;align-items:center;justify-content:center;font-size:.85rem;border:1px dashed #d1d5db}
  .cat-icon-badge{width:34px;height:34px;border-radius:8px;background:#eef2ff;color:#1e3a8a;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;border:1px solid #dbeafe}
  .icon-picker-wrap{border:1px solid #dee2e6;border-radius:10px;padding:12px;background:#f8fafc}
  .icon-picker-preview{display:flex;align-items:center;gap:10px;margin-bottom:10px;flex-wrap:wrap}
  .icon-picker-preview-box{width:42px;height:42px;border-radius:10px;background:#fff;border:1px solid #cbd5e1;display:inline-flex;align-items:center;justify-content:center;font-size:1.25rem;color:#0b2a4a}
  .icon-picker-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(44px,1fr));gap:6px;max-height:190px;overflow-y:auto;padding:4px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;margin-top:8px}
  .icon-picker-item{height:42px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;color:#334155;display:inline-flex;align-items:center;justify-content:center;font-size:1.05rem;cursor:pointer;transition:all .15s ease}
  .icon-picker-item:hover{background:#eff6ff;border-color:#93c5fd;color:#0b2a4a;transform:translateY(-1px)}
  .icon-picker-item.is-selected{background:#0b2a4a;border-color:#0b2a4a;color:#fff;box-shadow:0 2px 6px rgba(11,42,74,.25)}
  @media(max-width:768px){.cat-extra-row.cat-attr,.cat-extra-row.cat-opt{grid-template-columns:1fr 1fr}}
</style>
@endpush

@push('scripts')
<script>
(() => {
  const BASE = @json(url('admin/catalog'));
  const CSRF = @json(csrf_token());
  const $ = (s, r = document) => r.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const badge = (on, yes = 'Active', no = 'Inactive') => `<span class="badge ${on ? 'bg-success' : 'bg-secondary'}">${on ? yes : no}</span>`;
  const yn = (v) => (v ? '✓' : '—');

  let L = { categories: [], attributes: [], groups: [], units: [] };   // dropdown lookups
  let entity = 'categories', rows = [], editId = null;

  const TYPES = ['text', 'textarea', 'number', 'select', 'multiselect', 'boolean', 'color', 'date'].map((v) => [v, v]);
  const optsOf = (arr, label = (x) => x.name) => [['', '— none —'], ...arr.map((x) => [x.id, label(x)])];

  const DEFAULT_CAT_ICON = 'fa-solid fa-layer-group';
  const safeIcon = (ic) => {
    const s = String(ic || '').trim().toLowerCase();
    if (/^(fa-solid|fa-regular|fa-brands)\s+fa-[a-z0-9-]+$/.test(s)) return s;
    if (/^fa-[a-z0-9-]+$/.test(s)) return 'fa-solid ' + s;
    return DEFAULT_CAT_ICON;
  };

  const FA6_ICONS = [
    ['fa-solid fa-layer-group', 'default category group stack layers'],
    ['fa-solid fa-boxes-stacked', 'wholesale bulk boxes warehouse inventory'],
    ['fa-solid fa-box', 'box package shipping carton'],
    ['fa-solid fa-box-open', 'package open delivery'],
    ['fa-solid fa-box-archive', 'storage archive container'],
    ['fa-solid fa-wheat-awn', 'wheat grain rice paddy agriculture food'],
    ['fa-solid fa-bowl-rice', 'rice bowl flour grain food'],
    ['fa-solid fa-seedling', 'agro seedling plant farm organic crop'],
    ['fa-solid fa-leaf', 'leaf organic herb tea garden'],
    ['fa-solid fa-tree', 'coconut tree plantation palm wood'],
    ['fa-solid fa-carrot', 'vegetable carrot produce farm'],
    ['fa-solid fa-apple-whole', 'fruit apple food grocery'],
    ['fa-solid fa-lemon', 'citrus lemon fruit fresh'],
    ['fa-solid fa-pepper-hot', 'spice pepper chilli masala'],
    ['fa-solid fa-mortar-pestle', 'spices herbs grinding masala ayurveda'],
    ['fa-solid fa-bottle-droplet', 'oil coconut oil liquid bottle'],
    ['fa-solid fa-droplet', 'oil water liquid drop'],
    ['fa-solid fa-egg', 'dairy egg poultry'],
    ['fa-solid fa-mug-hot', 'coffee tea beverage cup'],
    ['fa-solid fa-utensils', 'dining kitchen restaurant cutlery'],
    ['fa-solid fa-fire-burner', 'cookware stove kitchen'],
    ['fa-solid fa-blender', 'mixer blender kitchen appliance'],
    ['fa-solid fa-mobile-screen-button', 'mobile phone smartphone electronics'],
    ['fa-solid fa-laptop', 'laptop computer notebook electronics'],
    ['fa-solid fa-desktop', 'desktop pc monitor computer'],
    ['fa-solid fa-tablet-screen-button', 'tablet ipad screen'],
    ['fa-solid fa-tv', 'television tv display smart screen'],
    ['fa-solid fa-headphones', 'audio headphones earbuds accessories'],
    ['fa-solid fa-volume-high', 'speaker sound audio'],
    ['fa-solid fa-keyboard', 'keyboard computer accessory'],
    ['fa-solid fa-computer-mouse', 'mouse computer peripheral'],
    ['fa-solid fa-print', 'printer scanner office'],
    ['fa-solid fa-camera', 'camera photo photography'],
    ['fa-solid fa-clock', 'watch smartwatch clock time'],
    ['fa-solid fa-plug', 'charger plug power adapter cable'],
    ['fa-solid fa-battery-full', 'battery power bank energy'],
    ['fa-solid fa-microchip', 'chip electronics hardware processor'],
    ['fa-solid fa-wifi', 'smart home network router'],
    ['fa-solid fa-couch', 'sofa couch furniture living room'],
    ['fa-solid fa-chair', 'chair office seat furniture'],
    ['fa-solid fa-bed', 'bed bedroom mattress furniture'],
    ['fa-solid fa-house', 'home house household'],
    ['fa-solid fa-door-open', 'door interior home'],
    ['fa-solid fa-lightbulb', 'lighting bulb lamp electrical'],
    ['fa-solid fa-fan', 'fan cooling appliance'],
    ['fa-solid fa-temperature-low', 'fridge refrigerator freezer ac'],
    ['fa-solid fa-shirt', 'shirt clothing apparel fashion men'],
    ['fa-solid fa-vest', 'vest jacket apparel wear'],
    ['fa-solid fa-vest-patches', 'ethnic wear fashion'],
    ['fa-solid fa-person', 'men menswear fashion'],
    ['fa-solid fa-person-dress', 'women womenswear dress'],
    ['fa-solid fa-child', 'boys kids children'],
    ['fa-solid fa-child-dress', 'girls kids children'],
    ['fa-solid fa-baby', 'baby infant kids'],
    ['fa-solid fa-shoe-prints', 'shoes footwear sandals'],
    ['fa-solid fa-bag-shopping', 'shopping bag tote fashion'],
    ['fa-solid fa-suitcase-rolling', 'luggage suitcase travel'],
    ['fa-solid fa-glasses', 'eyewear sunglasses optical'],
    ['fa-solid fa-gem', 'jewellery diamond luxury'],
    ['fa-solid fa-ring', 'ring jewellery accessories'],
    ['fa-solid fa-scissors', 'grooming salon beauty'],
    ['fa-solid fa-spray-can-sparkles', 'perfume cosmetics beauty'],
    ['fa-solid fa-pump-soap', 'skincare soap hygiene'],
    ['fa-solid fa-heart-pulse', 'health medical care appliance'],
    ['fa-solid fa-kit-medical', 'first aid medical pharmacy'],
    ['fa-solid fa-futbol', 'sports football game'],
    ['fa-solid fa-dumbbell', 'fitness gym exercise'],
    ['fa-solid fa-bicycle', 'cycle bicycle outdoor'],
    ['fa-solid fa-book', 'books stationery education'],
    ['fa-solid fa-pen-ruler', 'stationery office school'],
    ['fa-solid fa-trowel', 'garden tools farm'],
    ['fa-solid fa-flask', 'fertilizer chemical lab'],
    ['fa-solid fa-wrench', 'hardware tools repair'],
    ['fa-solid fa-hammer', 'construction tools'],
    ['fa-solid fa-screwdriver-wrench', 'maintenance tools'],
    ['fa-solid fa-car', 'automotive car vehicle'],
    ['fa-solid fa-motorcycle', 'bike motorcycle'],
    ['fa-solid fa-truck', 'logistics transport delivery'],
    ['fa-solid fa-ship', 'container shipping import export'],
    ['fa-solid fa-store', 'store shop retail'],
    ['fa-solid fa-tag', 'tag label offer'],
    ['fa-solid fa-tags', 'tags category deals'],
    ['fa-solid fa-star', 'featured top brand'],
    ['fa-solid fa-bolt', 'flash deal fast'],
    ['fa-solid fa-tape', 'tape adhesive packaging'],
    ['fa-solid fa-recycle', 'eco sustainable packaging'],
    ['fa-solid fa-industry', 'industrial manufacturing'],
    ['fa-solid fa-solar-panel', 'solar energy power'],
    ['fa-solid fa-water', 'water plumbing'],
    ['fa-solid fa-paint-roller', 'paint hardware decor'],
    ['fa-solid fa-paw', 'pet supplies animals'],
    ['fa-solid fa-music', 'musical instruments audio'],
    ['fa-solid fa-gamepad', 'gaming console'],
    ['fa-regular fa-gem', 'jewellery regular'],
    ['fa-regular fa-heart', 'wishlist care health'],
    ['fa-regular fa-star', 'featured regular'],
    ['fa-regular fa-clock', 'watch regular'],
    ['fa-regular fa-lightbulb', 'ideas lighting regular'],
    ['fa-brands fa-apple', 'apple iphone mac brand'],
    ['fa-brands fa-android', 'android phone brand'],
    ['fa-brands fa-usb', 'usb cable electronics'],
  ];

  /* ---- one config per entity: label, table columns, modal fields, optional extra editor ---- */
  const CFG = {
    categories: {
      label: 'category', cols: [
        ['Icon', (r) => `<span class="cat-icon-badge" title="${esc(safeIcon(r.icon))}"><i class="${esc(safeIcon(r.icon))}"></i></span>`],
        ['Image', (r) => r.image_url ? `<img class="cat-thumb" src="${esc(r.image_url)}" alt="">` : `<span class="cat-thumb-empty"><i class="fa-regular fa-image"></i></span>`],
        ['Name', (r) => `<span class="cat-indent" style="padding-left:${r.depth * 22}px">${r.depth ? '↳ ' : ''}<strong>${esc(r.name)}</strong></span>`],
        ['Parent', (r) => esc(r.parent || '—')],
        ['Slug', (r) => esc(r.slug)],
        ['Order', (r) => `<span class="badge bg-light text-dark border">${r.sort_order}</span>`],
        ['Trading', (r) => r.is_trading ? '<span class="badge bg-warning text-dark"><i class="fa-solid fa-handshake"></i> Trading</span>' : '<span class="text-muted">—</span>'],
        ['Status', (r) => badge(r.is_active)]],
      fields: () => [
        { n: 'name', l: 'Name', t: 'text', req: 1, w: 6 },
        { n: 'parent_id', l: 'Parent category', t: 'select', w: 6, search: 1, o: () => [['', '— top level —'], ...L.categories.filter((c) => c.depth < 2 && c.id !== editId).map((c) => [c.id, '— '.repeat(c.depth) + c.name])] },
        { n: 'slug', l: 'Slug', t: 'text', w: 6, help: 'Leave blank to generate from the name' },
        { n: 'sort_order', l: 'Sort order (navbar position)', t: 'number', w: 6, d: 0 },
        { n: 'icon', l: 'Category Icon (Font Awesome 6)', t: 'iconpicker', w: 12 },
        { n: 'is_active', l: 'Active (visible in navbar)', t: 'switch', w: 6, d: 1 },
        { n: 'is_trading', l: 'Trading Category (Wholesale)', t: 'switch', w: 6, d: 0 },
        { n: 'description', l: 'Description', t: 'textarea', w: 12 },
        { n: 'image', l: 'Featured Image', t: 'file', w: 12, url: 'image_url' },
        { n: 'meta_title', l: 'Meta title', t: 'text', w: 6 },
        { n: 'meta_description', l: 'Meta description', t: 'text', w: 6 }],
      extra: 'attrs',
    },
    attributes: {
      label: 'attribute', cols: [
        ['Name', (r) => `<strong>${esc(r.name)}</strong>`], ['Group', (r) => esc(r.group_name || '—')], ['Type', (r) => esc(r.input_type)],
        ['Unit', (r) => esc(r.unit_name || '—')], ['Options', (r) => r.options_count], ['Used in categories', (r) => r.categories_count],
        ['Filter', (r) => yn(r.is_filterable)], ['Variant', (r) => yn(r.is_variant_axis)], ['Visible', (r) => yn(r.is_visible)]],
      fields: () => [
        { n: 'name', l: 'Name', t: 'text', req: 1, w: 6 },
        { n: 'input_type', l: 'Input type', t: 'select', w: 6, o: () => TYPES, d: 'text' },
        { n: 'attribute_group_id', l: 'Group', t: 'select', w: 4, search: 1, o: () => optsOf(L.groups) },
        { n: 'unit_id', l: 'Unit (for numbers)', t: 'select', w: 4, search: 1, o: () => optsOf(L.units) },
        { n: 'slug', l: 'Slug', t: 'text', w: 4 },
        { n: 'is_filterable', l: 'Filterable', t: 'switch', w: 4 }, { n: 'is_searchable', l: 'Searchable', t: 'switch', w: 4 },
        { n: 'is_comparable', l: 'Comparable', t: 'switch', w: 4 }, { n: 'is_variant_axis', l: 'Variant option (Size / Colour)', t: 'switch', w: 4 },
        { n: 'is_visible', l: 'Visible on product page', t: 'switch', w: 4, d: 1 }, { n: 'sort_order', l: 'Sort order', t: 'number', w: 4, d: 0 }],
      extra: 'options',
    },
    'attribute-groups': {
      label: 'attribute group', cols: [['Name', (r) => `<strong>${esc(r.name)}</strong>`], ['Slug', (r) => esc(r.slug)], ['Attributes', (r) => r.attributes_count], ['Order', (r) => r.sort_order]],
      fields: () => [{ n: 'name', l: 'Name', t: 'text', req: 1, w: 6 }, { n: 'slug', l: 'Slug', t: 'text', w: 4 }, { n: 'sort_order', l: 'Sort order', t: 'number', w: 2, d: 0 }],
    },
    units: {
      label: 'unit', cols: [['Name', (r) => `<strong>${esc(r.name)}</strong>`], ['Short', (r) => esc(r.short_name)], ['Type', (r) => esc(r.type)],
        ['Base unit', (r) => esc(r.base_name || '—')], ['Factor', (r) => (r.base_name ? Number(r.conversion_factor) : '—')], ['Decimals', (r) => yn(r.allow_decimal)]],
      fields: () => [
        { n: 'name', l: 'Name', t: 'text', req: 1, w: 6 }, { n: 'short_name', l: 'Short name', t: 'text', req: 1, w: 3 },
        { n: 'type', l: 'Type', t: 'select', w: 3, o: () => ['count', 'weight', 'length', 'area', 'volume', 'pack'].map((v) => [v, v]), d: 'count' },
        { n: 'base_unit_id', l: 'Base unit', t: 'select', w: 5, search: 1, o: () => [['', '— none (this is a base unit) —'], ...L.units.filter((u) => u.id !== editId).map((u) => [u.id, u.name])] },
        { n: 'conversion_factor', l: 'Base units in 1 of this', t: 'number', w: 4, d: 1, step: 'any' },
        { n: 'allow_decimal', l: 'Allow decimal qty', t: 'switch', w: 3 }],
    },
    brands: {
      label: 'brand', cols: [['', (r) => (r.logo_url ? `<img class="cat-thumb" src="${esc(r.logo_url)}" alt="">` : '')], ['Name', (r) => `<strong>${esc(r.name)}</strong>`],
        ['Slug', (r) => esc(r.slug)], ['Products', (r) => r.products_count], ['Status', (r) => badge(r.is_active)]],
      fields: () => [{ n: 'name', l: 'Name', t: 'text', req: 1, w: 6 }, { n: 'slug', l: 'Slug', t: 'text', w: 4 }, { n: 'is_active', l: 'Active', t: 'switch', w: 2, d: 1 },
        { n: 'logo', l: 'Logo', t: 'file', w: 12, url: 'logo_url' }],
    },
  };

  /* ---- http ---- */
  async function api(method, url, body) {
    const o = { method, headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
    if (body) o.body = body;
    const res = await fetch(url, o); let j = null; try { j = await res.json(); } catch (e) {}
    if (!res.ok) { const m = j && j.errors ? Object.values(j.errors).flat() : [(j && j.message) || 'Request failed']; const e = new Error(m[0]); e.messages = m; throw e; }
    return j;
  }
  function flash(msg, type = 'success') {
    const a = $('#catAlert'); a.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show">${esc(msg)}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
    setTimeout(() => (a.innerHTML = ''), 4500);
  }

  /* ---- modal (bootstrap 5 with a tiny fallback) ---- */
  const modalEl = $('#catModal');
  let backdrop = null;
  const modal = {
    show() { if (window.bootstrap) return bootstrap.Modal.getOrCreateInstance(modalEl).show(); modalEl.style.display = 'block'; modalEl.classList.add('show'); backdrop = document.createElement('div'); backdrop.className = 'modal-backdrop fade show'; document.body.appendChild(backdrop); },
    hide() { if (window.bootstrap) return bootstrap.Modal.getOrCreateInstance(modalEl).hide(); modalEl.style.display = 'none'; modalEl.classList.remove('show'); backdrop && backdrop.remove(); },
  };
  document.querySelectorAll('[data-cat-close]').forEach((b) => b.addEventListener('click', () => modal.hide()));

  /* ---- table ---- */
  async function loadLookups() { L = await api('GET', BASE + '/lookups'); }
  async function load() {
    const c = CFG[entity];
    $('#catHead').innerHTML = c.cols.map(([h]) => `<th>${h}</th>`).join('') + '<th class="text-end">Actions</th>';
    $('#catBody').innerHTML = `<tr><td colspan="${c.cols.length + 1}" class="text-center text-muted py-4">Loading…</td></tr>`;
    rows = await api('GET', `${BASE}/${entity}`);
    draw();
  }
  function draw() {
    const c = CFG[entity], q = $('#catSearch').value.trim().toLowerCase();
    const list = rows.filter((r) => !q || JSON.stringify(r).toLowerCase().includes(q));
    $('#catBody').innerHTML = list.length ? list.map((r) => `<tr data-id="${r.id}">${c.cols.map(([, f]) => `<td>${f(r)}</td>`).join('')}
      <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary" data-act="edit"><i class="fa fa-pen"></i></button>
      <button class="btn btn-sm btn-outline-danger" data-act="del"><i class="fa fa-trash"></i></button></td></tr>`).join('')
      : `<tr><td colspan="${c.cols.length + 1}" class="text-center text-muted py-4">Nothing here yet.</td></tr>`;
  }
  $('#catSearch').addEventListener('input', draw);
  $('#catTabs').addEventListener('click', (e) => {
    const a = e.target.closest('[data-entity]'); if (!a) return; e.preventDefault();
    document.querySelectorAll('#catTabs .nav-link').forEach((x) => x.classList.toggle('active', x === a));
    entity = a.dataset.entity; $('#catAddLabel').textContent = CFG[entity].label; $('#catSearch').value = '';
    load().catch((er) => flash(er.message, 'danger'));
  });
  $('#catBody').addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]'); if (!b) return;
    const id = +b.closest('tr').dataset.id;
    try {
      if (b.dataset.act === 'edit') return openForm(await api('GET', `${BASE}/${entity}/${id}`));
      if (!confirm('Delete this ' + CFG[entity].label + '?')) return;
      await api('DELETE', `${BASE}/${entity}/${id}`);
      flash('Deleted.'); await loadLookups(); load();
    } catch (er) { flash(er.messages.join(' '), 'danger'); }
  });
  $('#catAddBtn').addEventListener('click', () => openForm(null));

  /* ---- form builder ---- */
  function openForm(data) {
    const c = CFG[entity]; editId = data ? data.id : null;
    $('#catModalTitle').textContent = (data ? 'Edit ' : 'Add ') + c.label;
    $('#catErrors').innerHTML = '';
    $('#catFields').innerHTML = c.fields().map((f) => {
      const v = data ? data[f.n] : f.d;
      const id = 'cf_' + f.n, col = `col-md-${f.w || 6}`;
      let input;
      if (f.t === 'select') input = `<select class="form-select${f.search ? ' js-searchable-select' : ''}" id="${id}" name="${f.n}">${f.o().map(([val, lab]) => `<option value="${esc(val)}" ${String(v ?? '') === String(val) ? 'selected' : ''}>${esc(lab)}</option>`).join('')}</select>`;
      else if (f.t === 'iconpicker') {
        const cur = v ? safeIcon(v) : '';
        const prev = cur || DEFAULT_CAT_ICON;
        input = `<div class="icon-picker-wrap" id="iconPickerWrap">
          <input type="hidden" id="${id}" name="${f.n}" value="${esc(cur)}">
          <div class="icon-picker-preview">
            <span class="icon-picker-preview-box" id="ipPreviewBox"><i class="${esc(prev)}"></i></span>
            <div class="flex-grow-1">
              <div class="small fw-semibold" id="ipLabel">${cur ? esc(cur) : 'Default fallback (' + DEFAULT_CAT_ICON + ')'}</div>
              <div class="text-muted" style="font-size:.75rem">Click an icon below or search by keyword.</div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="ipClearBtn" ${cur ? '' : 'disabled'}>Clear Icon</button>
          </div>
          <input type="search" class="form-control form-control-sm" id="ipSearch" placeholder="Search icons (e.g. coconut, rice, mobile, shirt, sofa, box)...">
          <div class="icon-picker-grid" id="ipGrid"></div>
        </div>`;
      }
      else if (f.t === 'textarea') input = `<textarea class="form-control" id="${id}" name="${f.n}" rows="3">${esc(v)}</textarea>`;
      else if (f.t === 'switch') return `<div class="${col} d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="${id}" name="${f.n}" ${+v ? 'checked' : ''}><label class="form-check-label" for="${id}">${f.l}</label></div></div>`;
      else if (f.t === 'file') input = `${data && data[f.url] ? `<div class="mb-2"><img class="cat-thumb" src="${esc(data[f.url])}" alt=""> <label class="ms-2 small"><input type="checkbox" name="remove_image"> remove</label></div>` : ''}<input class="form-control" type="file" id="${id}" name="${f.n}" accept="image/*">`;
      else input = `<input class="form-control" type="${f.t}" id="${id}" name="${f.n}" value="${esc(v)}" ${f.step ? `step="${f.step}"` : ''} ${f.t === 'number' ? 'min="0"' : ''}>`;
      return `<div class="${col}"><label class="form-label" for="${id}">${f.l}${f.req ? ' <span class="text-danger">*</span>' : ''}</label>${input}${f.help ? `<small class="text-muted">${f.help}</small>` : ''}</div>`;
    }).join('');

    const x = $('#catExtra'); x.innerHTML = ''; x.hidden = false;
    if ($('#iconPickerWrap')) initIconPicker();
    if (c.extra === 'attrs') renderAttrs(x, data ? data.attrs : []);
    if (c.extra === 'options') { renderOptions(x, data ? data.options : []); const t = $('#cf_input_type'), tog = () => (x.hidden = !['select', 'multiselect', 'color'].includes(t.value)); t.addEventListener('change', tog); tog(); }
    modal.show();
    if (window.initAdminSearchableSelect) window.initAdminSearchableSelect(modalEl);
  }

  function initIconPicker() {
    const input = $('#cf_icon'), search = $('#ipSearch'), grid = $('#ipGrid'),
          prevBox = $('#ipPreviewBox'), label = $('#ipLabel'), clearBtn = $('#ipClearBtn');
    if (!input || !grid) return;

    const renderGrid = () => {
      const q = (search.value || '').trim().toLowerCase();
      const cur = input.value;
      const list = FA6_ICONS.filter(([cls, kw]) => !q || cls.includes(q) || kw.includes(q));
      grid.innerHTML = list.length
        ? list.map(([cls, kw]) => `<button type="button" class="icon-picker-item${cur === cls ? ' is-selected' : ''}" data-icon="${esc(cls)}" title="${esc(cls + ' (' + kw + ')')}"><i class="${esc(cls)}"></i></button>`).join('')
        : '<div class="text-muted small p-2" style="grid-column:1/-1">No icons match your search.</div>';
    };

    const setIcon = (cls) => {
      input.value = cls;
      const shown = cls || DEFAULT_CAT_ICON;
      prevBox.innerHTML = `<i class="${esc(shown)}"></i>`;
      label.textContent = cls ? cls : `Default fallback (${DEFAULT_CAT_ICON})`;
      clearBtn.disabled = !cls;
      renderGrid();
    };

    grid.addEventListener('click', (e) => {
      const btn = e.target.closest('.icon-picker-item');
      if (btn) setIcon(btn.dataset.icon);
    });
    clearBtn.addEventListener('click', () => setIcon(''));
    search.addEventListener('input', renderGrid);
    renderGrid();
  }

  /* category -> attribute assignment rows */
  const attrOptionsHtml = (selectedId = '') => `<option value="">Select attribute…</option>${L.attributes.map((a) => `<option value="${a.id}" ${String(a.id) === String(selectedId) ? 'selected' : ''}>${esc(a.name)} (${a.input_type})</option>`).join('')}`;
  function attrRow(r = {}) {
    const tri = (v) => `<option value="" ${v === '' || v == null ? 'selected' : ''}>Default</option><option value="1" ${v === 1 ? 'selected' : ''}>Yes</option><option value="0" ${v === 0 ? 'selected' : ''}>No</option>`;
    return `<div class="cat-extra-row cat-attr">
      <div class="a-attr-wrap">
        <select class="form-select form-select-sm a-attr js-searchable-select" data-placeholder="Search attribute…">${attrOptionsHtml(r.attribute_id ?? '')}</select>
        <button type="button" class="btn btn-sm btn-outline-primary text-nowrap a-new-attr" title="Create new attribute"><i class="fa fa-plus"></i> New Attribute</button>
      </div>
      <label class="small"><input type="checkbox" class="a-req" ${r.is_required ? 'checked' : ''}> Required</label>
      <select class="form-select form-select-sm a-filter">${tri(r.is_filterable)}</select>
      <select class="form-select form-select-sm a-axis">${tri(r.is_variant_axis)}</select>
      <select class="form-select form-select-sm a-applies">${['both', 'retail', 'wholesale'].map((v) => `<option ${v === (r.applies_to || 'both') ? 'selected' : ''}>${v}</option>`).join('')}</select>
      <input type="number" class="form-control form-control-sm a-sort" min="0" value="${r.sort_order ?? 0}">
      <button type="button" class="btn btn-sm btn-outline-danger a-del">&times;</button></div>`;
  }
  function renderAttrs(x, list) {
    x.innerHTML = `<div class="cat-extra-box"><h6 class="mb-1">Attributes for this category</h6>
      <p class="small text-muted">Sub-categories inherit these automatically. “Default” follows the attribute’s own setting.</p>
      <div class="cat-extra-row cat-attr cat-extra-head"><span>Attribute</span><span></span><span>Filterable</span><span>Variant option</span><span>Applies to</span><span>Order</span><span></span></div>
      <div id="attrRows">${list.map(attrRow).join('')}</div>
      <button type="button" class="btn btn-sm btn-outline-primary" id="attrAdd"><i class="fa fa-plus"></i> Add attribute</button></div>`;
    $('#attrAdd').onclick = () => {
      $('#attrRows').insertAdjacentHTML('beforeend', attrRow({ sort_order: $('#attrRows').children.length }));
      if (window.initAdminSearchableSelect) window.initAdminSearchableSelect($('#attrRows'));
    };
    $('#attrRows').onclick = (e) => {
      if (e.target.closest('.a-del')) {
        e.target.closest('.cat-extra-row').remove();
        return;
      }
      const newBtn = e.target.closest('.a-new-attr');
      if (newBtn) {
        openQuickAttrModal(newBtn.closest('.cat-extra-row'));
      }
    };
    if (window.initAdminSearchableSelect) window.initAdminSearchableSelect($('#attrRows'));
  }

  /* ---- Quick New Attribute modal inside Category form ---- */
  const qAttrModalEl = $('#quickAttrModal');
  const qAttrModal = {
    show() { if (window.bootstrap) return bootstrap.Modal.getOrCreateInstance(qAttrModalEl).show(); qAttrModalEl.style.display = 'block'; qAttrModalEl.classList.add('show'); },
    hide() { if (window.bootstrap) return bootstrap.Modal.getOrCreateInstance(qAttrModalEl).hide(); qAttrModalEl.style.display = 'none'; qAttrModalEl.classList.remove('show'); },
  };
  document.querySelectorAll('[data-qattr-close]').forEach((b) => b.addEventListener('click', () => qAttrModal.hide()));

  let activeAttrRow = null;
  function toggleQaOptions() {
    const t = $('#qa_input_type').value;
    $('#qaOptionsWrap').hidden = !['select', 'multiselect', 'color'].includes(t);
  }
  $('#qa_input_type')?.addEventListener('change', toggleQaOptions);
  $('#qaOptAdd')?.addEventListener('click', () => $('#qaOptRows').insertAdjacentHTML('beforeend', optRow({ sort_order: $('#qaOptRows').children.length })));
  $('#qaOptBulk')?.addEventListener('click', () => {
    const t = prompt('One option per line:'); if (!t) return;
    t.split('\n').map((s) => s.trim()).filter(Boolean).forEach((s) => $('#qaOptRows').insertAdjacentHTML('beforeend', optRow({ label: s, sort_order: $('#qaOptRows').children.length })));
  });
  $('#qaOptRows')?.addEventListener('click', (e) => e.target.closest('.o-del') && e.target.closest('.cat-extra-row').remove());

  function openQuickAttrModal(targetRow) {
    activeAttrRow = targetRow;
    $('#quickAttrErrors').innerHTML = '';
    $('#quickAttrForm').reset();
    $('#qa_visible').checked = true;
    $('#qaOptRows').innerHTML = '';
    toggleQaOptions();

    $('#qa_group').innerHTML = optsOf(L.groups).map(([val, lab]) => `<option value="${esc(val)}">${esc(lab)}</option>`).join('');
    $('#qa_unit').innerHTML = optsOf(L.units).map(([val, lab]) => `<option value="${esc(val)}">${esc(lab)}</option>`).join('');
    if (window.refreshAdminSearchableSelect) {
      window.refreshAdminSearchableSelect($('#qa_group'));
      window.refreshAdminSearchableSelect($('#qa_unit'));
    }

    qAttrModal.show();
    setTimeout(() => $('#qa_name')?.focus(), 150);
  }

  $('#quickAttrForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = $('#quickAttrSaveBtn');
    btn.disabled = true;
    $('#quickAttrErrors').innerHTML = '';

    const fd = new FormData();
    fd.append('name', $('#qa_name').value);
    fd.append('input_type', $('#qa_input_type').value);
    fd.append('attribute_group_id', $('#qa_group').value);
    fd.append('unit_id', $('#qa_unit').value);
    fd.append('slug', $('#qa_slug').value);
    fd.append('sort_order', $('#qa_sort').value || 0);
    fd.append('is_filterable', $('#qa_filterable').checked ? 1 : 0);
    fd.append('is_searchable', $('#qa_searchable').checked ? 1 : 0);
    fd.append('is_comparable', $('#qa_comparable').checked ? 1 : 0);
    fd.append('is_variant_axis', $('#qa_variant').checked ? 1 : 0);
    fd.append('is_visible', $('#qa_visible').checked ? 1 : 0);

    const qaOpts = [...document.querySelectorAll('#qaOptRows .cat-extra-row')].map((r) => ({
      id: null,
      label: $('.o-label', r).value,
      value: $('.o-value', r).value,
      color_hex: $('.o-hex', r).value,
      sort_order: +$('.o-sort', r).value || 0,
    }));
    fd.append('options_json', JSON.stringify(qaOpts));

    try {
      const created = await api('POST', `${BASE}/attributes`, fd);
      await loadLookups();

      document.querySelectorAll('#attrRows .a-attr').forEach((sel) => {
        const row = sel.closest('.cat-extra-row');
        const nextVal = (row === activeAttrRow && created && created.id) ? String(created.id) : sel.value;
        sel.innerHTML = attrOptionsHtml(nextVal);
        sel.value = nextVal;
        if (window.refreshAdminSearchableSelect) {
          window.refreshAdminSearchableSelect(sel);
        }
      });

      qAttrModal.hide();
      activeAttrRow = null;
    } catch (er) {
      const msgs = er.messages || [er.message || 'Could not create attribute.'];
      $('#quickAttrErrors').innerHTML = `<div class="alert alert-danger py-2">${msgs.map(esc).join('<br>')}</div>`;
    } finally {
      btn.disabled = false;
    }
  });
  const collectAttrs = () => [...document.querySelectorAll('#attrRows .cat-extra-row')].filter((r) => $('.a-attr', r).value).map((r) => ({
    attribute_id: +$('.a-attr', r).value, is_required: $('.a-req', r).checked, is_filterable: $('.a-filter', r).value,
    is_variant_axis: $('.a-axis', r).value, applies_to: $('.a-applies', r).value, sort_order: +$('.a-sort', r).value || 0 }));

  /* attribute -> options rows */
  const optRow = (o = {}) => `<div class="cat-extra-row cat-opt" data-id="${o.id || ''}">
      <input class="form-control form-control-sm o-label" placeholder="Label (e.g. Large)" value="${esc(o.label)}">
      <input class="form-control form-control-sm o-value" placeholder="Value (auto)" value="${esc(o.value)}">
      <input class="form-control form-control-sm o-hex" placeholder="#colour" value="${esc(o.color_hex)}">
      <input type="number" class="form-control form-control-sm o-sort" min="0" value="${o.sort_order ?? 0}">
      <button type="button" class="btn btn-sm btn-outline-danger o-del">&times;</button></div>`;
  function renderOptions(x, list) {
    x.innerHTML = `<div class="cat-extra-box"><h6 class="mb-1">Options</h6>
      <p class="small text-muted">The choices sellers can pick (sizes, colours, materials…). Colour hex is optional.</p>
      <div class="cat-extra-row cat-opt cat-extra-head"><span>Label</span><span>Value</span><span>Colour</span><span>Order</span><span></span></div>
      <div id="optRows">${list.map(optRow).join('')}</div>
      <button type="button" class="btn btn-sm btn-outline-primary" id="optAdd"><i class="fa fa-plus"></i> Add option</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="optBulk">Paste many</button></div>`;
    $('#optAdd').onclick = () => $('#optRows').insertAdjacentHTML('beforeend', optRow({ sort_order: $('#optRows').children.length }));
    $('#optBulk').onclick = () => {
      const t = prompt('One option per line:'); if (!t) return;
      t.split('\n').map((s) => s.trim()).filter(Boolean).forEach((s) => $('#optRows').insertAdjacentHTML('beforeend', optRow({ label: s, sort_order: $('#optRows').children.length })));
    };
    $('#optRows').onclick = (e) => e.target.closest('.o-del') && e.target.closest('.cat-extra-row').remove();
  }
  const collectOpts = () => [...document.querySelectorAll('#optRows .cat-extra-row')].map((r) => ({ id: r.dataset.id ? +r.dataset.id : null,
    label: $('.o-label', r).value, value: $('.o-value', r).value, color_hex: $('.o-hex', r).value, sort_order: +$('.o-sort', r).value || 0 }));

  /* ---- submit ---- */
  $('#catForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const c = CFG[entity], fd = new FormData();
    c.fields().forEach((f) => {
      const el = $(`[name="${f.n}"]`, e.target); if (!el) return;
      if (f.t === 'switch') fd.append(f.n, el.checked ? 1 : 0);
      else if (f.t === 'file') { if (el.files[0]) fd.append(f.n, el.files[0]); }
      else fd.append(f.n, el.value);
    });
    const rm = $('[name="remove_image"]', e.target); if (rm && rm.checked) fd.append('remove_image', 1);
    if (c.extra === 'attrs') fd.append('attrs_json', JSON.stringify(collectAttrs()));
    if (c.extra === 'options') fd.append('options_json', JSON.stringify(collectOpts()));
    if (editId) fd.append('_method', 'PUT');

    const btn = $('#catSaveBtn'); btn.disabled = true;
    try {
      const res = await api('POST', editId ? `${BASE}/${entity}/${editId}` : `${BASE}/${entity}`, fd);
      modal.hide(); flash(res.message); await loadLookups(); await load();
    } catch (er) {
      $('#catErrors').innerHTML = `<div class="alert alert-danger"><ul class="mb-0">${er.messages.map((m) => `<li>${esc(m)}</li>`).join('')}</ul></div>`;
      $('.modal-body', modalEl).scrollTop = 0;
    } finally { btn.disabled = false; }
  });

  loadLookups().then(load).catch((er) => flash(er.message, 'danger'));
})();
</script>
@endpush

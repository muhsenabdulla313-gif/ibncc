{{-- Inline Quick-Create Modals for Category, Brand, Unit, and Size (Admin Product Create/Edit) --}}

{{-- 1. Quick Add New Category Modal --}}
<div class="modal fade" id="quickCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-sitemap text-primary me-1"></i> Add New Category</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="quickCategoryErrors"></div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="qcat_name">Category Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="qcat_name" placeholder="e.g. Organic Spices">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="qcat_parent">Parent Category <small class="text-muted">(optional)</small></label>
                    <select id="qcat_parent" class="form-select form-select-sm">
                        <option value="">— Root Category (Top Level) —</option>
                        @foreach($categories as $cat)
                            @if(($cat->depth ?? 0) < 2)
                                <option value="{{ $cat->id }}">{{ $cat->full_path }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="d-flex gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="qcat_active" checked>
                        <label class="form-check-label small" for="qcat_active">Active</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="qcat_trading">
                        <label class="form-check-label small" for="qcat_trading">Trading / Wholesale Category</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary" id="btnSaveQuickCategory">Save Category</button>
            </div>
        </div>
    </div>
</div>

{{-- 2. Quick Add New Brand Modal --}}
<div class="modal fade" id="quickBrandModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-trademark text-primary me-1"></i> Add New Brand</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="quickBrandErrors"></div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="qb_name">Brand Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="qb_name" placeholder="e.g. Malabar Gold">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="qb_categories">Assign to Category <span class="text-danger">*</span></label>
                    <select id="qb_categories" class="form-select form-select-sm" multiple size="5">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->full_path }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted">The product's selected category is auto-selected. Hold Ctrl/Cmd to pick multiple.</small>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-bold" for="qb_description">Description <small class="text-muted">(optional)</small></label>
                    <textarea id="qb_description" rows="2" class="form-control form-control-sm" placeholder="Short brand summary..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary" id="btnSaveQuickBrand">Save Brand</button>
            </div>
        </div>
    </div>
</div>

{{-- 3. Quick Add New Unit Modal --}}
<div class="modal fade" id="quickUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-balance-scale text-primary me-1"></i> Add New Unit</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="quickUnitErrors"></div>
                <div class="mb-2">
                    <label class="form-label small fw-bold" for="qu_name">Unit Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="qu_name" placeholder="e.g. Carton">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold" for="qu_short">Short Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="qu_short" placeholder="e.g. ctn">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold" for="qu_type">Type <span class="text-danger">*</span></label>
                    <select id="qu_type" class="form-select form-select-sm">
                        <option value="count">Count (pcs, box, set)</option>
                        <option value="weight">Weight (kg, g, ton)</option>
                        <option value="volume">Volume (L, ml)</option>
                        <option value="length">Length (m, ft)</option>
                        <option value="area">Area (sqft, sqm)</option>
                        <option value="pack">Pack / Bundle</option>
                    </select>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="qu_decimal">
                    <label class="form-check-label small" for="qu_decimal">Allow decimal quantities (e.g. 1.5 kg)</label>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary" id="btnSaveQuickUnit">Save Unit</button>
            </div>
        </div>
    </div>
</div>

{{-- 4. Quick Add New Size Modal --}}
<div class="modal fade" id="quickSizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-ruler text-primary me-1"></i> Add New Size</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="quickSizeErrors"></div>
                <div class="mb-1">
                    <label class="form-label small fw-bold" for="qs_label">Size Label <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="qs_label" placeholder="e.g. XXL, 42, 500g">
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary" id="btnSaveQuickSize">Save Size</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    const catStoreUrl = @json(route('admin.catalog.store', 'categories'));
    const unitStoreUrl = @json(route('admin.catalog.store', 'units'));
    const brandStoreUrl = @json(route('admin.brands.store'));
    const quickOptionUrl = @json(route('admin.products.quick-option'));
    const sizeAttrId = @json($sizeAttribute?->id);

    const catSelect = document.querySelector('select[name="category_id"]');
    const brandSelect = document.querySelector('select[name="brand_id"]');
    const unitSelect = document.querySelector('select[name="unit_id"]');

    function showErr(el, data, fallback) {
        const msgs = data?.errors
            ? Object.values(data.errors).flat()
            : [data?.message || fallback];
        el.innerHTML = `<div class="alert alert-danger py-1 px-2 small mb-2">${msgs.map(m => `<div>${String(m).replace(/</g, '&lt;')}</div>`).join('')}</div>`;
    }

    function setSelectValue(sel, value) {
        if (!sel) return;
        sel.value = String(value);
        if (window.refreshAdminSearchableSelect) window.refreshAdminSearchableSelect(sel);
        if (window.jQuery) {
            window.jQuery(sel).val(String(value)).trigger('change');
        } else {
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    /* ---- 1. Quick Category ---- */
    const qCatEl = document.getElementById('quickCategoryModal');
    const qCatErr = document.getElementById('quickCategoryErrors');
    const qCatName = document.getElementById('qcat_name');
    const qCatParent = document.getElementById('qcat_parent');
    const qCatActive = document.getElementById('qcat_active');
    const qCatTrading = document.getElementById('qcat_trading');
    const btnSaveCat = document.getElementById('btnSaveQuickCategory');

    document.querySelectorAll('.btn-quick-category').forEach(btn => {
        btn.addEventListener('click', function () {
            if (qCatErr) qCatErr.innerHTML = '';
            if (qCatName) qCatName.value = '';
            if (qCatParent && catSelect && catSelect.value) {
                const match = Array.from(qCatParent.options).find(o => o.value === catSelect.value);
                qCatParent.value = match ? catSelect.value : '';
            }
            if (window.bootstrap && qCatEl) {
                window.bootstrap.Modal.getOrCreateInstance(qCatEl).show();
                setTimeout(() => qCatName?.focus(), 200);
            }
        });
    });

    if (btnSaveCat) {
        btnSaveCat.addEventListener('click', async function () {
            const name = (qCatName?.value || '').trim();
            if (!name) {
                showErr(qCatErr, null, 'Please enter a category name.');
                return;
            }
            btnSaveCat.disabled = true;
            qCatErr.innerHTML = '';
            try {
                const fd = new FormData();
                fd.append('name', name);
                if (qCatParent?.value) fd.append('parent_id', qCatParent.value);
                fd.append('is_active', qCatActive?.checked ? '1' : '0');
                fd.append('is_trading', qCatTrading?.checked ? '1' : '0');

                const res = await fetch(catStoreUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.id) {
                    showErr(qCatErr, data, 'Could not create category.');
                    return;
                }

                const parentLabel = qCatParent?.value ? (qCatParent.selectedOptions[0]?.textContent || '').trim() : '';
                const fullLabel = parentLabel ? `${parentLabel} > ${name}` : name;

                if (catSelect) {
                    catSelect.appendChild(new Option(fullLabel, String(data.id), true, true));
                    setSelectValue(catSelect, data.id);
                }
                const qbCats = document.getElementById('qb_categories');
                if (qbCats) qbCats.appendChild(new Option(fullLabel, String(data.id)));

                if (window.bootstrap && qCatEl) window.bootstrap.Modal.getOrCreateInstance(qCatEl).hide();
            } catch (err) {
                showErr(qCatErr, null, 'Network error while creating category.');
            } finally {
                btnSaveCat.disabled = false;
            }
        });
    }

    /* ---- 2. Quick Brand ---- */
    const qBrandEl = document.getElementById('quickBrandModal');
    const qBrandErr = document.getElementById('quickBrandErrors');
    const qBrandName = document.getElementById('qb_name');
    const qBrandCats = document.getElementById('qb_categories');
    const qBrandDesc = document.getElementById('qb_description');
    const btnSaveBrand = document.getElementById('btnSaveQuickBrand');

    document.querySelectorAll('.btn-quick-brand').forEach(btn => {
        btn.addEventListener('click', function () {
            if (qBrandErr) qBrandErr.innerHTML = '';
            if (qBrandName) qBrandName.value = '';
            if (qBrandDesc) qBrandDesc.value = '';
            if (qBrandCats) {
                const curCat = catSelect ? String(catSelect.value || '') : '';
                Array.from(qBrandCats.options).forEach(o => {
                    o.selected = curCat !== '' && o.value === curCat;
                });
            }
            if (window.bootstrap && qBrandEl) {
                window.bootstrap.Modal.getOrCreateInstance(qBrandEl).show();
                setTimeout(() => qBrandName?.focus(), 200);
            }
        });
    });

    if (btnSaveBrand) {
        btnSaveBrand.addEventListener('click', async function () {
            const name = (qBrandName?.value || '').trim();
            const selectedCats = qBrandCats ? Array.from(qBrandCats.selectedOptions).map(o => o.value).filter(Boolean) : [];
            if (!name) {
                showErr(qBrandErr, null, 'Please enter a brand name.');
                return;
            }
            if (!selectedCats.length) {
                showErr(qBrandErr, null, 'Please select at least one category for this brand.');
                return;
            }
            btnSaveBrand.disabled = true;
            qBrandErr.innerHTML = '';
            try {
                const fd = new FormData();
                fd.append('name', name);
                fd.append('is_active', '1');
                if (qBrandDesc?.value?.trim()) fd.append('description', qBrandDesc.value.trim());
                selectedCats.forEach(cid => fd.append('categories[]', cid));

                const res = await fetch(brandStoreUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.brand) {
                    showErr(qBrandErr, data, 'Could not create brand.');
                    return;
                }

                // If product has no category selected yet, select the first category chosen for the brand
                if (catSelect && !catSelect.value && selectedCats.length) {
                    setSelectValue(catSelect, selectedCats[0]);
                }

                if (brandSelect) {
                    const existing = Array.from(brandSelect.options).find(o => o.value === String(data.brand.id));
                    if (!existing) {
                        brandSelect.appendChild(new Option(data.brand.name, String(data.brand.id), true, true));
                    }
                    setSelectValue(brandSelect, data.brand.id);
                }

                const brandHint = document.getElementById('adminBrandHint');
                if (brandHint) {
                    brandHint.textContent = `Brand "${data.brand.name}" created and selected.`;
                    brandHint.className = 'form-text text-success';
                }

                if (window.bootstrap && qBrandEl) window.bootstrap.Modal.getOrCreateInstance(qBrandEl).hide();
            } catch (err) {
                showErr(qBrandErr, null, 'Network error while creating brand.');
            } finally {
                btnSaveBrand.disabled = false;
            }
        });
    }

    /* ---- 3. Quick Unit ---- */
    const qUnitEl = document.getElementById('quickUnitModal');
    const qUnitErr = document.getElementById('quickUnitErrors');
    const qUnitName = document.getElementById('qu_name');
    const qUnitShort = document.getElementById('qu_short');
    const qUnitType = document.getElementById('qu_type');
    const qUnitDecimal = document.getElementById('qu_decimal');
    const btnSaveUnit = document.getElementById('btnSaveQuickUnit');

    document.querySelectorAll('.btn-quick-unit').forEach(btn => {
        btn.addEventListener('click', function () {
            if (qUnitErr) qUnitErr.innerHTML = '';
            if (qUnitName) qUnitName.value = '';
            if (qUnitShort) qUnitShort.value = '';
            if (qUnitDecimal) qUnitDecimal.checked = false;
            if (window.bootstrap && qUnitEl) {
                window.bootstrap.Modal.getOrCreateInstance(qUnitEl).show();
                setTimeout(() => qUnitName?.focus(), 200);
            }
        });
    });

    if (btnSaveUnit) {
        btnSaveUnit.addEventListener('click', async function () {
            const name = (qUnitName?.value || '').trim();
            const shortName = (qUnitShort?.value || '').trim() || name.toLowerCase().slice(0, 10);
            if (!name) {
                showErr(qUnitErr, null, 'Please enter a unit name.');
                return;
            }
            btnSaveUnit.disabled = true;
            qUnitErr.innerHTML = '';
            try {
                const fd = new FormData();
                fd.append('name', name);
                fd.append('short_name', shortName);
                fd.append('type', qUnitType?.value || 'count');
                fd.append('allow_decimal', qUnitDecimal?.checked ? '1' : '0');

                const res = await fetch(unitStoreUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.id) {
                    showErr(qUnitErr, data, 'Could not create unit.');
                    return;
                }

                if (unitSelect) {
                    unitSelect.appendChild(new Option(name, String(data.id), true, true));
                    setSelectValue(unitSelect, data.id);
                }

                if (window.bootstrap && qUnitEl) window.bootstrap.Modal.getOrCreateInstance(qUnitEl).hide();
            } catch (err) {
                showErr(qUnitErr, null, 'Network error while creating unit.');
            } finally {
                btnSaveUnit.disabled = false;
            }
        });
    }

    /* ---- 4. Quick Size ---- */
    const qSizeEl = document.getElementById('quickSizeModal');
    const qSizeErr = document.getElementById('quickSizeErrors');
    const qSizeLabel = document.getElementById('qs_label');
    const btnSaveSize = document.getElementById('btnSaveQuickSize');
    let activeSizeSelect = null;

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.btn-quick-size');
        if (!trigger) return;
        activeSizeSelect = trigger.closest('td, .d-flex')?.querySelector('.nv-size-select') || null;
        if (qSizeErr) qSizeErr.innerHTML = '';
        if (qSizeLabel) qSizeLabel.value = '';
        if (window.bootstrap && qSizeEl) {
            window.bootstrap.Modal.getOrCreateInstance(qSizeEl).show();
            setTimeout(() => qSizeLabel?.focus(), 200);
        }
    });

    if (btnSaveSize) {
        btnSaveSize.addEventListener('click', async function () {
            const label = (qSizeLabel?.value || '').trim();
            if (!label) {
                showErr(qSizeErr, null, 'Please enter a size label.');
                return;
            }
            btnSaveSize.disabled = true;
            qSizeErr.innerHTML = '';
            try {
                const res = await fetch(quickOptionUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        attribute_id: sizeAttrId || null,
                        attribute_name: 'size',
                        label: label
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.option) {
                    showErr(qSizeErr, data, 'Could not save size.');
                    return;
                }

                const opt = data.option;
                if (Array.isArray(window.adminSizeOptions)) {
                    window.adminSizeOptions.push({ id: opt.id, label: opt.label });
                }

                document.querySelectorAll('.nv-size-select').forEach(sel => {
                    sel.appendChild(new Option(opt.label, String(opt.id)));
                    if (sel === activeSizeSelect) {
                        setSelectValue(sel, opt.id);
                    } else if (window.refreshAdminSearchableSelect) {
                        window.refreshAdminSearchableSelect(sel);
                    }
                });

                if (window.bootstrap && qSizeEl) window.bootstrap.Modal.getOrCreateInstance(qSizeEl).hide();
            } catch (err) {
                showErr(qSizeErr, null, 'Network error while saving size.');
            } finally {
                btnSaveSize.disabled = false;
            }
        });
    }
});
</script>

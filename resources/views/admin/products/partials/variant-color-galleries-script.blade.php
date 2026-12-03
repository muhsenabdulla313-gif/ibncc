<script>
(function () {
    const colorOptions = @json(($colorAttribute?->options ?? collect())->map(fn ($o) => ['id' => $o->id, 'label' => $o->label ?? $o->value, 'hex' => $o->color_hex])->values());
    const sizeOptions = @json(($sizeAttribute?->options ?? collect())->map(fn ($o) => ['id' => $o->id, 'label' => $o->label ?? $o->value])->values());
    window.adminSizeOptions = sizeOptions;
    const existingColorIds = new Set(@json(array_map('intval', array_keys($colorGroups ?? []))));
    const catAttrEndpoint = @json(url('admin/products/category-attributes'));
    const quickColorEndpoint = @json(route('admin.products.quick-color'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

    const tbody = document.getElementById('newVariantsTbody');
    const addBtn = document.getElementById('btnAddNewVariant');
    const dynamicGalleries = document.getElementById('dynamicColorGalleries');
    let varIdx = 0;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function currentSaleType() {
        return document.querySelector('input[name="sale_type"]:checked')?.value || 'retail';
    }

    function currentPricingMode() {
        return document.querySelector('input[name="pricing_mode"]:checked')?.value || 'common';
    }

    function isWholesaleActive() {
        const st = currentSaleType();
        return st === 'wholesale' || st === 'both';
    }

    function syncPricingAndSaleTypeUI() {
        const st = currentSaleType();
        const pm = currentPricingMode();
        const ws = isWholesaleActive();

        const wholesaleCard = document.getElementById('wholesaleCard');
        const tiersCard = document.getElementById('tiersCard');
        const commonPricingBox = document.getElementById('commonPricingSection');
        const variantPricingHint = document.getElementById('variantPricingHint');
        const priceInput = document.querySelector('input[name="price"]');

        // Wholesale & Bulk Specifications visibility
        if (wholesaleCard) wholesaleCard.hidden = !ws;
        if (tiersCard) tiersCard.hidden = !ws || pm === 'variant';

        // Common vs Variant-specific retail pricing visibility
        if (commonPricingBox) commonPricingBox.hidden = (pm === 'variant');
        if (variantPricingHint) variantPricingHint.hidden = (pm !== 'variant');
        if (priceInput) priceInput.required = (pm === 'common');

        // Toggle per-variant Price / MRP / Tiers columns across existing & new variant tables
        document.querySelectorAll('.vp-col').forEach(el => {
            el.hidden = (pm !== 'variant');
        });
        document.querySelectorAll('.vp-ws-col').forEach(el => {
            el.hidden = !(pm === 'variant' && ws);
        });
    }

    window.syncProductPricingUI = syncPricingAndSaleTypeUI;

    document.querySelectorAll('input[name="sale_type"]').forEach(r => r.addEventListener('change', syncPricingAndSaleTypeUI));
    document.querySelectorAll('input[name="pricing_mode"]').forEach(r => r.addEventListener('change', syncPricingAndSaleTypeUI));

    /* ---------- Category-Specific Attributes AJAX ---------- */
    const catSelect = document.querySelector('select[name="category_id"]');
    const attrCard = document.getElementById('categoryAttributesCard');
    const attrBody = document.getElementById('categoryAttributesBody');
    const attrBadge = document.getElementById('catAttrCountBadge');

    async function loadCategoryAttributes(catId) {
        if (!attrCard || !attrBody) return;
        if (!catId) {
            attrCard.hidden = true;
            attrBody.innerHTML = '';
            return;
        }
        // Snapshot current values before refreshing
        const snapshot = {};
        attrBody.querySelectorAll('[name^="product_details["]').forEach(el => {
            snapshot[el.name] = el.multiple
                ? Array.from(el.selectedOptions).map(o => o.value)
                : el.value;
        });

        try {
            const res = await fetch(`${catAttrEndpoint}/${encodeURIComponent(catId)}?sale_type=${encodeURIComponent(currentSaleType())}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const details = Array.isArray(data.details) ? data.details : [];
            if (attrBadge) attrBadge.textContent = `${details.length} attribute(s)`;

            if (!details.length) {
                attrCard.hidden = true;
                attrBody.innerHTML = '';
                return;
            }

            attrCard.hidden = false;
            attrBody.innerHTML = details.map(a => {
                const nameAttr = `product_details[${a.id}]`;
                const prev = snapshot[nameAttr] ?? snapshot[nameAttr + '[]'] ?? a.value ?? '';
                const unitTxt = a.unit ? ` <small class="text-muted">(${esc(a.unit)})</small>` : '';
                const reqTxt = a.is_required ? ' <span class="text-danger">*</span>' : '';
                let field = '';

                if (a.input_type === 'textarea') {
                    field = `<textarea name="${nameAttr}" rows="2" class="form-control">${esc(prev)}</textarea>`;
                } else if (a.input_type === 'number') {
                    field = `<input type="number" step="any" name="${nameAttr}" class="form-control" value="${esc(prev)}">`;
                } else if (a.input_type === 'date') {
                    field = `<input type="date" name="${nameAttr}" class="form-control" value="${esc(prev)}">`;
                } else if (a.input_type === 'boolean') {
                    field = `<select name="${nameAttr}" class="form-select"><option value="">— Select —</option><option value="1" ${String(prev) === '1' ? 'selected' : ''}>Yes</option><option value="0" ${String(prev) === '0' ? 'selected' : ''}>No</option></select>`;
                } else if (a.input_type === 'select' || a.input_type === 'color') {
                    const opts = (a.options || []).map(o => `<option value="${o.id}" ${String(prev) === String(o.id) ? 'selected' : ''}>${esc(o.label)}</option>`).join('');
                    field = `<select name="${nameAttr}" class="form-select js-searchable-select" data-placeholder="Select ${esc(a.name)}..."><option value="">— Select —</option>${opts}</select>`;
                } else if (a.input_type === 'multiselect') {
                    const arr = Array.isArray(prev) ? prev.map(String) : [];
                    const opts = (a.options || []).map(o => `<option value="${o.id}" ${arr.includes(String(o.id)) ? 'selected' : ''}>${esc(o.label)}</option>`).join('');
                    field = `<select name="${nameAttr}[]" class="form-select" multiple>${opts}</select>`;
                } else {
                    field = `<input type="text" name="${nameAttr}" class="form-control" value="${esc(prev)}">`;
                }

                return `<div class="col-md-6"><label class="form-label fw-semibold">${esc(a.name)}${unitTxt}${reqTxt}</label>${field}</div>`;
            }).join('');

            if (window.initAdminSearchableSelect) window.initAdminSearchableSelect(attrBody);
        } catch (e) {
            // keep existing attributes on transient failure
        }
    }

    if (catSelect) {
        if (window.jQuery) {
            window.jQuery(catSelect).on('change', function () { loadCategoryAttributes(this.value); });
        } else {
            catSelect.addEventListener('change', function () { loadCategoryAttributes(this.value); });
        }
    }

    /* ---------- Variant Rows & Colour Galleries ---------- */
    function buildColorSelect(idx, selectedId = '') {
        let opts = '<option value="">— No Colour —</option>';
        colorOptions.forEach(o => {
            opts += `<option value="${o.id}" ${String(o.id) === String(selectedId) ? 'selected' : ''}>${esc(o.label)}</option>`;
        });
        return `
            <div class="d-flex gap-1 align-items-center">
                <div class="flex-grow-1" style="min-width:130px;">
                    <select name="new_variants[${idx}][color_option_id]" class="form-select form-select-sm nv-color-select js-searchable-select" data-placeholder="Search colour...">${opts}</select>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap btn-quick-color" title="Add New Colour">
                    <i class="fa fa-plus"></i>
                </button>
            </div>
        `;
    }

    function buildSizeSelect(idx) {
        let opts = '<option value="">— No Size —</option>';
        sizeOptions.forEach(o => {
            opts += `<option value="${o.id}">${esc(o.label)}</option>`;
        });
        return `
            <div class="d-flex gap-1 align-items-center">
                <div class="flex-grow-1" style="min-width:95px">
                    <select name="new_variants[${idx}][size_option_id]" class="form-select form-select-sm nv-size-select js-searchable-select" data-placeholder="Size...">${opts}</select>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap btn-quick-size" title="Add New Size">
                    <i class="fa fa-plus"></i>
                </button>
            </div>
        `;
    }

    function syncDynamicColorGalleries() {
        if (!dynamicGalleries || !tbody) return;

        const selectedColors = new Map();
        tbody.querySelectorAll('.nv-color-select').forEach(sel => {
            const val = parseInt(sel.value, 10);
            if (val > 0 && !existingColorIds.has(val)) {
                const found = colorOptions.find(o => Number(o.id) === val);
                if (found) selectedColors.set(val, found);
            }
        });

        dynamicGalleries.querySelectorAll('[data-dyn-color-id]').forEach(el => {
            const cid = parseInt(el.dataset.dynColorId, 10);
            if (!selectedColors.has(cid)) el.remove();
        });

        selectedColors.forEach((opt, cid) => {
            if (dynamicGalleries.querySelector(`[data-dyn-color-id="${cid}"]`)) return;

            const box = document.createElement('div');
            box.className = 'border rounded p-3 mb-3 adm-uploader-box';
            box.dataset.dynColorId = String(cid);
            box.dataset.primaryRadio = `color_primary_choice_${cid}`;

            const swatch = opt.hex
                ? `<span class="adm-color-swatch me-1" style="background:${esc(opt.hex)};"></span>`
                : '';

            box.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <strong>${swatch}${esc(opt.label)} — Colour Image Gallery</strong>
                        <small class="text-muted d-block">Shared across all sizes of ${esc(opt.label)}</small>
                    </div>
                </div>
                <input type="hidden" name="color_primary_new_index[${cid}]" class="adm-primary-new-index" value="0">
                <input type="file" name="color_images[${cid}][]" class="d-none adm-file-input" accept="image/*" multiple>
                <div class="adm-dropzone">
                    <i class="fa fa-cloud-upload-alt text-primary me-1"></i>
                    <span class="small fw-semibold">Click or drop ${esc(opt.label)} images here</span>
                </div>
                <div class="adm-img-grid adm-new-preview-grid"></div>
            `;
            dynamicGalleries.appendChild(box);
            if (window.initAdminMultiUploader) window.initAdminMultiUploader(box);
        });
    }

    if (addBtn && tbody) {
        addBtn.addEventListener('click', function () {
            const idx = varIdx++;
            const pm = currentPricingMode();
            const ws = isWholesaleActive();
            const tr = document.createElement('tr');
            tr.dataset.nvIdx = String(idx);
            tr.innerHTML = `
                <td>${buildColorSelect(idx)}</td>
                <td>${buildSizeSelect(idx)}</td>
                <td><input type="text" name="new_variants[${idx}][sku]" class="form-control form-control-sm" placeholder="Auto SKU"></td>
                <td class="vp-col" ${pm !== 'variant' ? 'hidden' : ''}><input type="number" step="0.01" min="0" name="new_variants[${idx}][price]" class="form-control form-control-sm" placeholder="Price"></td>
                <td class="vp-col" ${pm !== 'variant' ? 'hidden' : ''}><input type="number" step="0.01" min="0" name="new_variants[${idx}][mrp]" class="form-control form-control-sm" placeholder="MRP"></td>
                <td><input type="number" step="1" min="0" name="new_variants[${idx}][stock]" class="form-control form-control-sm" placeholder="100"></td>
                <td class="vp-ws-col text-center" ${!(pm === 'variant' && ws) ? 'hidden' : ''}>
                    <button type="button" class="btn btn-xs btn-outline-warning btn-toggle-nv-tiers" data-idx="${idx}" title="Wholesale Tiers">Tiers</button>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-xs btn-outline-danger nv-remove" title="Remove"><i class="fa fa-trash"></i></button>
                </td>
            `;
            tbody.appendChild(tr);

            const tierTr = document.createElement('tr');
            tierTr.className = 'nv-tiers-row bg-light';
            tierTr.dataset.nvTiersFor = String(idx);
            tierTr.hidden = true;
            tierTr.innerHTML = `
                <td colspan="8" class="p-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-warning-emphasis">Wholesale Tiers for Variant #${idx + 1}</small>
                        <button type="button" class="btn btn-xs btn-outline-primary btn-add-vt-row" data-prefix="new_variant_tiers[${idx}]">+ Add Tier</button>
                    </div>
                    <div class="vt-rows-wrap"></div>
                </td>
            `;
            tbody.appendChild(tierTr);

            if (window.initAdminSearchableSelect) window.initAdminSearchableSelect(tr);
            if (window.jQuery) {
                window.jQuery(tr).find('.nv-color-select').on('change', syncDynamicColorGalleries);
            }
        });

        tbody.addEventListener('change', function (e) {
            if (e.target.classList.contains('nv-color-select')) syncDynamicColorGalleries();
        });

        tbody.addEventListener('click', function (e) {
            const rem = e.target.closest('.nv-remove');
            if (rem) {
                const tr = rem.closest('tr');
                const idx = tr?.dataset.nvIdx;
                tr?.remove();
                if (idx !== undefined) {
                    tbody.querySelector(`tr[data-nv-tiers-for="${idx}"]`)?.remove();
                }
                syncDynamicColorGalleries();
                return;
            }
            const tBtn = e.target.closest('.btn-toggle-nv-tiers');
            if (tBtn) {
                const tierRow = tbody.querySelector(`tr[data-nv-tiers-for="${tBtn.dataset.idx}"]`);
                if (tierRow) tierRow.hidden = !tierRow.hidden;
            }
        });
    }

    /* ---------- Per-Variant Wholesale Tiers Helper (Existing & New) ---------- */
    let vtCounter = 500;
    document.addEventListener('click', function (e) {
        const toggleEx = e.target.closest('.btn-toggle-ex-tiers');
        if (toggleEx) {
            const row = document.getElementById(`exTiersRow_${toggleEx.dataset.vid}`);
            if (row) row.hidden = !row.hidden;
            return;
        }
        const addVt = e.target.closest('.btn-add-vt-row');
        if (addVt) {
            const wrap = addVt.closest('td')?.querySelector('.vt-rows-wrap');
            if (!wrap) return;
            const k = vtCounter++;
            const prefix = addVt.dataset.prefix;
            const div = document.createElement('div');
            div.className = 'd-flex gap-2 align-items-center mb-1 vt-row';
            div.innerHTML = `
                <input type="number" min="1" step="1" name="${prefix}[${k}][min_qty]" class="form-control form-control-sm" placeholder="Min Qty" style="width:110px">
                <input type="number" min="1" step="1" name="${prefix}[${k}][max_qty]" class="form-control form-control-sm" placeholder="Max Qty (∞)" style="width:120px">
                <input type="number" min="0" step="0.01" name="${prefix}[${k}][price]" class="form-control form-control-sm" placeholder="Price (₹)" style="width:120px">
                <button type="button" class="btn btn-xs btn-outline-danger btn-del-vt-row">&times;</button>
            `;
            wrap.appendChild(div);
            return;
        }
        const delVt = e.target.closest('.btn-del-vt-row');
        if (delVt) {
            delVt.closest('.vt-row')?.remove();
        }
    });

    /* ---------- Quick Add New Colour Modal ---------- */
    const qcModalEl = document.getElementById('quickColorModal');
    const qcLabel = document.getElementById('qc_label');
    const qcHex = document.getElementById('qc_hex');
    const qcPicker = document.getElementById('qc_picker');
    const qcErrors = document.getElementById('quickColorErrors');
    const qcSaveBtn = document.getElementById('btnSaveQuickColor');
    let activeColorSelect = null;

    if (qcPicker && qcHex) {
        qcPicker.addEventListener('input', () => { qcHex.value = qcPicker.value; });
        qcHex.addEventListener('input', () => {
            if (/^#[0-9a-fA-F]{6}$/.test(qcHex.value.trim())) qcPicker.value = qcHex.value.trim();
        });
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-quick-color');
        if (!btn || !qcModalEl) return;
        activeColorSelect = btn.closest('td')?.querySelector('.nv-color-select') || null;
        if (qcErrors) qcErrors.innerHTML = '';
        if (qcLabel) qcLabel.value = '';
        if (window.bootstrap) bootstrap.Modal.getOrCreateInstance(qcModalEl).show();
        setTimeout(() => qcLabel?.focus(), 150);
    });

    qcSaveBtn?.addEventListener('click', async function () {
        const label = (qcLabel?.value || '').trim();
        const hex = (qcHex?.value || '').trim();
        if (!label) {
            if (qcErrors) qcErrors.innerHTML = '<div class="alert alert-danger py-1 small mb-2">Colour name is required.</div>';
            return;
        }
        qcSaveBtn.disabled = true;
        if (qcErrors) qcErrors.innerHTML = '';

        try {
            const res = await fetch(quickColorEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ label, color_hex: hex || null })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                const msg = data.errors ? Object.values(data.errors).flat().join('<br>') : (data.message || 'Could not save colour.');
                if (qcErrors) qcErrors.innerHTML = `<div class="alert alert-danger py-1 small mb-2">${msg}</div>`;
                return;
            }

            const opt = data.option;
            colorOptions.push({ id: opt.id, label: opt.label, hex: opt.color_hex });

            document.querySelectorAll('.nv-color-select').forEach(sel => {
                const isTrigger = (sel === activeColorSelect);
                const curVal = isTrigger ? String(opt.id) : sel.value;
                const newOpt = new Option(opt.label, String(opt.id), isTrigger, isTrigger);
                sel.appendChild(newOpt);
                sel.value = curVal;
                if (window.refreshAdminSearchableSelect) window.refreshAdminSearchableSelect(sel);
                if (isTrigger && window.jQuery) window.jQuery(sel).trigger('change');
            });

            syncDynamicColorGalleries();
            if (window.bootstrap) bootstrap.Modal.getOrCreateInstance(qcModalEl).hide();
        } catch (err) {
            if (qcErrors) qcErrors.innerHTML = '<div class="alert alert-danger py-1 small mb-2">Network error. Please try again.</div>';
        } finally {
            qcSaveBtn.disabled = false;
        }
    });

    syncPricingAndSaleTypeUI();
})();
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const catSelect = document.querySelector('select[name="category_id"]');
    const brandSelect = document.querySelector('select[name="brand_id"]');
    const brandHint = document.getElementById('adminBrandHint');
    const endpointBase = @json(url('admin/brands/by-category'));

    if (!catSelect || !brandSelect) return;

    async function loadCategoryBrands(categoryId, preserveValue) {
        const targetVal = preserveValue !== undefined ? String(preserveValue || '') : String(brandSelect.value || '');
        brandSelect.innerHTML = '<option value="">Generic / Unbranded</option>';

        if (!categoryId) {
            if (brandHint) {
                brandHint.textContent = 'Select a category first to view assigned brands.';
                brandHint.className = 'form-text text-muted';
            }
            if (window.refreshAdminSearchableSelect) window.refreshAdminSearchableSelect(brandSelect);
            return;
        }

        try {
            const res = await fetch(`${endpointBase}/${encodeURIComponent(categoryId)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const list = Array.isArray(data.brands) ? data.brands : [];

            list.forEach(b => {
                const opt = new Option(b.name, String(b.id), false, String(b.id) === targetVal);
                brandSelect.appendChild(opt);
            });

            if (window.refreshAdminSearchableSelect) window.refreshAdminSearchableSelect(brandSelect);

            if (brandHint) {
                if (!list.length) {
                    brandHint.textContent = 'No active brands are assigned to this category yet. You may leave it as Generic / Unbranded or assign brands under Brands.';
                    brandHint.className = 'form-text text-warning';
                } else {
                    brandHint.textContent = `${list.length} brand(s) available for the selected category.`;
                    brandHint.className = 'form-text text-muted';
                }
            }
        } catch (err) {
            if (window.refreshAdminSearchableSelect) window.refreshAdminSearchableSelect(brandSelect);
            if (brandHint) {
                brandHint.textContent = 'Could not load category brands.';
                brandHint.className = 'form-text text-danger';
            }
        }
    }

    if (window.jQuery) {
        window.jQuery(catSelect).on('change', function () {
            loadCategoryBrands(this.value, brandSelect.value);
        });
    } else {
        catSelect.addEventListener('change', function () {
            loadCategoryBrands(this.value, brandSelect.value);
        });
    }
});
</script>

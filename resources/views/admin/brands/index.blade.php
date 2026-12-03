@extends('layouts.admin')

@section('body')
<div class="container-fluid">
    <div class="page-inner">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
            <div>
                <h3 class="fw-bold mb-1">Brand Management</h3>
                <p class="text-muted mb-0">Manage brands, logos, descriptions, active status, and category assignments.</p>
            </div>
            <button type="button" class="btn btn-primary" id="btnAddBrand">
                <i class="fa-solid fa-plus me-1"></i> Add Brand
            </button>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.brands.index') }}" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Search Brand</label>
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, slug, or description...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Filter by Category</label>
                        <select name="category_id" class="form-select js-searchable-select" data-placeholder="Search category...">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>
                                    {{ $cat->full_path }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted mb-1">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <a href="{{ route('admin.brands.index') }}" class="btn btn-light">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Logo</th>
                            <th>Brand</th>
                            <th>Assigned Categories</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($brands as $brand)
                            <tr>
                                <td style="width:64px;">
                                    @if ($brand->logo)
                                        <img src="{{ asset($brand->logo) }}" alt="{{ $brand->name }}" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;">
                                    @else
                                        <span class="d-inline-flex align-items-center justify-content-center bg-light text-muted border rounded" style="width:44px;height:44px;">
                                            <i class="fa-solid fa-tag"></i>
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $brand->name }}</div>
                                    <small class="text-muted">{{ $brand->slug }}</small>
                                    @if ($brand->description)
                                        <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($brand->description, 80) }}</div>
                                    @endif
                                </td>
                                <td style="max-width:340px;">
                                    @forelse ($brand->categories as $cat)
                                        <span class="badge bg-light text-dark border me-1 mb-1">{{ $cat->full_path }}</span>
                                    @empty
                                        <span class="badge bg-warning text-dark">Unassigned</span>
                                    @endforelse
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark">{{ $brand->products_count }}</span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.brands.toggle', $brand) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $brand->is_active ? 'btn-success' : 'btn-secondary' }}" title="Toggle status">
                                            {{ $brand->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary btn-edit-brand"
                                            data-id="{{ $brand->id }}"
                                            data-name="{{ $brand->name }}"
                                            data-slug="{{ $brand->slug }}"
                                            data-description="{{ $brand->description }}"
                                            data-active="{{ $brand->is_active ? '1' : '0' }}"
                                            data-logo="{{ $brand->logo ? asset($brand->logo) : '' }}"
                                            data-categories='@json($brand->categories->pluck("id")->values())'
                                            data-action="{{ route('admin.brands.update', $brand) }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="d-inline" data-confirm="Delete brand {{ $brand->name }}?" data-confirm-title="Delete Brand?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No brands found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-3">
                    {{ $brands->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Create / Edit Brand Modal --}}
<div class="modal fade" id="brandModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="brandModalForm" method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="brandMethodInput" value="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="brandModalTitle">Add Brand</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="bfName" class="form-control" required maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Slug</label>
                        <input type="text" name="slug" id="bfSlug" class="form-control" placeholder="Auto-generated if blank" maxlength="255">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="bfActive" checked>
                            <label class="form-check-label" for="bfActive">Active</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" id="bfDesc" class="form-control" rows="2" maxlength="2000" placeholder="Optional brand overview..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Logo</label>
                        <div id="bfLogoPreview" class="mb-2 d-none align-items-center gap-3">
                            <img src="" alt="Brand logo" id="bfLogoImg" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;">
                            <label class="small text-muted mb-0">
                                <input type="checkbox" name="remove_logo" value="1" id="bfRemoveLogo"> Remove existing logo
                            </label>
                        </div>
                        <input type="file" name="logo" id="bfLogo" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted">JPG, PNG, or WEBP up to 2 MB.</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Assigned Categories <span class="text-danger">*</span></label>
                        <input type="search" id="bfCatSearch" class="form-control form-control-sm mb-2" placeholder="Search categories...">
                        <div class="border rounded p-2" style="max-height:240px;overflow-y:auto;" id="bfCatList">
                            @foreach ($categories as $cat)
                                <label class="d-flex align-items-center gap-2 py-1 px-2 rounded hover-bg-light bf-cat-row" data-cat-text="{{ strtolower($cat->full_path) }}" style="cursor:pointer;">
                                    <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="form-check-input mt-0 bf-cat-chk">
                                    <span class="small">{{ $cat->full_path }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="text-muted">Select one or more categories where this brand should appear.</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="bfSaveBtn">Save Brand</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('brandModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const form = document.getElementById('brandModalForm');
    const titleEl = document.getElementById('brandModalTitle');
    const methodEl = document.getElementById('brandMethodInput');
    const storeUrl = @json(route('admin.brands.store'));

    const nameEl = document.getElementById('bfName');
    const slugEl = document.getElementById('bfSlug');
    const descEl = document.getElementById('bfDesc');
    const activeEl = document.getElementById('bfActive');
    const logoWrap = document.getElementById('bfLogoPreview');
    const logoImg = document.getElementById('bfLogoImg');
    const removeLogoEl = document.getElementById('bfRemoveLogo');
    const logoFileEl = document.getElementById('bfLogo');
    const catSearchEl = document.getElementById('bfCatSearch');
    const catChecks = Array.from(document.querySelectorAll('.bf-cat-chk'));
    const catRows = Array.from(document.querySelectorAll('.bf-cat-row'));

    function filterCategories() {
        const q = (catSearchEl.value || '').trim().toLowerCase();
        catRows.forEach(row => {
            row.classList.toggle('d-none', q !== '' && !row.dataset.catText.includes(q));
            row.classList.toggle('d-flex', q === '' || row.dataset.catText.includes(q));
        });
    }
    catSearchEl?.addEventListener('input', filterCategories);

    document.getElementById('btnAddBrand')?.addEventListener('click', function () {
        titleEl.textContent = 'Add Brand';
        form.action = storeUrl;
        methodEl.value = 'POST';
        nameEl.value = '';
        slugEl.value = '';
        descEl.value = '';
        activeEl.checked = true;
        logoFileEl.value = '';
        removeLogoEl.checked = false;
        logoWrap.classList.add('d-none');
        logoWrap.classList.remove('d-flex');
        catChecks.forEach(c => { c.checked = false; });
        catSearchEl.value = '';
        filterCategories();
        modal.show();
    });

    document.querySelectorAll('.btn-edit-brand').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = this.dataset;
            const assigned = JSON.parse(d.categories || '[]').map(Number);

            titleEl.textContent = 'Edit Brand: ' + d.name;
            form.action = d.action;
            methodEl.value = 'PUT';
            nameEl.value = d.name || '';
            slugEl.value = d.slug || '';
            descEl.value = d.description || '';
            activeEl.checked = d.active === '1';
            logoFileEl.value = '';
            removeLogoEl.checked = false;

            if (d.logo) {
                logoImg.src = d.logo;
                logoWrap.classList.remove('d-none');
                logoWrap.classList.add('d-flex');
            } else {
                logoWrap.classList.add('d-none');
                logoWrap.classList.remove('d-flex');
            }

            catChecks.forEach(c => { c.checked = assigned.includes(Number(c.value)); });
            catSearchEl.value = '';
            filterCategories();
            modal.show();
        });
    });
});
</script>
@endpush

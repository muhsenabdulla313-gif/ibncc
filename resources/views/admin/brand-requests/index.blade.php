@extends('layouts.admin')

@section('body')
<div class="container-fluid">
    <div class="page-inner">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
            <div>
                <h3 class="fw-bold mb-1">Seller Brand Requests</h3>
                <p class="text-muted mb-0">Review, approve, or reject new brand requests submitted by sellers.</p>
            </div>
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
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
                <ul class="nav nav-pills">
                    <li class="nav-item">
                        <a class="nav-link {{ !request('status') ? 'active' : '' }}" href="{{ route('admin.brand-requests.index') }}">
                            All <span class="badge bg-light text-dark ms-1">{{ $counts['all'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request('status') === 'pending' ? 'active' : '' }}" href="{{ route('admin.brand-requests.index', ['status' => 'pending']) }}">
                            Pending <span class="badge bg-warning text-dark ms-1">{{ $counts['pending'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request('status') === 'approved' ? 'active' : '' }}" href="{{ route('admin.brand-requests.index', ['status' => 'approved']) }}">
                            Approved <span class="badge bg-success ms-1">{{ $counts['approved'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request('status') === 'rejected' ? 'active' : '' }}" href="{{ route('admin.brand-requests.index', ['status' => 'rejected']) }}">
                            Rejected <span class="badge bg-danger ms-1">{{ $counts['rejected'] }}</span>
                        </a>
                    </li>
                </ul>

                <form method="GET" action="{{ route('admin.brand-requests.index') }}" class="d-flex gap-2">
                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search brand, seller, category...">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Seller</th>
                            <th>Requested Brand</th>
                            <th>Category</th>
                            <th>Logo</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Admin Notes</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $req)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $req->seller?->name ?? 'Seller' }}</div>
                                    <small class="text-muted">{{ $req->seller?->email }}</small>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $req->brand_name }}</div>
                                    @if ($req->description)
                                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($req->description, 60) }}</small>
                                    @endif
                                    @if ($req->approvedBrand)
                                        <div class="small text-success mt-1">
                                            <i class="fa-solid fa-link me-1"></i>Linked: {{ $req->approvedBrand->name }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $req->category?->full_path ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    @if ($req->logo)
                                        <img src="{{ asset($req->logo) }}" alt="{{ $req->brand_name }}" style="width:40px;height:40px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;">
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="small text-muted text-nowrap">{{ $req->created_at?->format('M d, Y') }}</td>
                                <td>
                                    @if ($req->status === 'approved')
                                        <span class="badge bg-success">Approved</span>
                                    @elseif ($req->status === 'rejected')
                                        <span class="badge bg-danger">Rejected</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    @endif
                                </td>
                                <td style="max-width:220px;">
                                    <small class="text-muted">{{ $req->admin_notes ? \Illuminate\Support\Str::limit($req->admin_notes, 80) : '—' }}</small>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary btn-view-req"
                                            data-seller="{{ $req->seller?->name }}"
                                            data-email="{{ $req->seller?->email }}"
                                            data-brand="{{ $req->brand_name }}"
                                            data-category="{{ $req->category?->full_path }}"
                                            data-desc="{{ $req->description }}"
                                            data-logo="{{ $req->logo ? asset($req->logo) : '' }}"
                                            data-status="{{ ucfirst($req->status) }}"
                                            data-notes="{{ $req->admin_notes }}"
                                            data-date="{{ $req->created_at?->format('M d, Y H:i') }}">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    @if ($req->status === 'pending')
                                        <button type="button"
                                                class="btn btn-sm btn-outline-success btn-approve-req"
                                                data-brand="{{ $req->brand_name }}"
                                                data-category="{{ $req->category?->full_path }}"
                                                data-action="{{ route('admin.brand-requests.approve', $req) }}">
                                            <i class="fa-solid fa-check"></i> Approve
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger btn-reject-req"
                                                data-brand="{{ $req->brand_name }}"
                                                data-action="{{ route('admin.brand-requests.reject', $req) }}">
                                            <i class="fa-solid fa-xmark"></i> Reject
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No brand requests found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-3">
                    {{ $requests->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- View Details Modal --}}
<div class="modal fade" id="reqViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rvTitle">Brand Request Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="rvBody"></div>
        </div>
    </div>
</div>

{{-- Approve Modal --}}
<div class="modal fade" id="reqApproveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="reqApproveForm" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Approve Brand Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Approve <strong id="raBrand"></strong> and assign it to <strong id="raCat"></strong>?</p>
                <p class="small text-muted mb-3">If this brand already exists, it will be reused and linked to the category without creating duplicates.</p>
                <label class="form-label small fw-semibold">Admin Notes (optional)</label>
                <textarea name="admin_notes" class="form-control" rows="2" maxlength="1000" placeholder="Optional note for records..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Confirm Approval</button>
            </div>
        </form>
    </div>
</div>

{{-- Reject Modal --}}
<div class="modal fade" id="reqRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="reqRejectForm" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Reject Brand Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Reject request for <strong id="rrBrand"></strong>?</p>
                <label class="form-label small fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                <textarea name="admin_notes" class="form-control" rows="3" required minlength="3" maxlength="1000" placeholder="Explain why the request was rejected (visible to the seller)..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Reject Request</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const viewModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('reqViewModal'));
    const appModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('reqApproveModal'));
    const rejModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('reqRejectModal'));

    document.querySelectorAll('.btn-view-req').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = this.dataset;
            document.getElementById('rvTitle').textContent = 'Request: ' + d.brand;
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            document.getElementById('rvBody').innerHTML = `
                ${d.logo ? `<div class="mb-3 text-center"><img src="${esc(d.logo)}" alt="" style="max-height:90px;border-radius:10px;border:1px solid #e2e8f0;"></div>` : ''}
                <p class="mb-1"><strong>Seller:</strong> ${esc(d.seller)} (${esc(d.email)})</p>
                <p class="mb-1"><strong>Brand Name:</strong> ${esc(d.brand)}</p>
                <p class="mb-1"><strong>Category:</strong> ${esc(d.category)}</p>
                <p class="mb-1"><strong>Status:</strong> ${esc(d.status)}</p>
                <p class="mb-2"><strong>Submitted:</strong> ${esc(d.date)}</p>
                ${d.desc ? `<p class="mb-2"><strong>Description:</strong><br><span class="text-muted">${esc(d.desc)}</span></p>` : ''}
                ${d.notes ? `<p class="mb-0"><strong>Admin Notes:</strong><br><span class="text-muted">${esc(d.notes)}</span></p>` : ''}
            `;
            viewModal.show();
        });
    });

    document.querySelectorAll('.btn-approve-req').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('raBrand').textContent = this.dataset.brand;
            document.getElementById('raCat').textContent = this.dataset.category;
            document.getElementById('reqApproveForm').action = this.dataset.action;
            appModal.show();
        });
    });

    document.querySelectorAll('.btn-reject-req').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('rrBrand').textContent = this.dataset.brand;
            document.getElementById('reqRejectForm').action = this.dataset.action;
            rejModal.show();
        });
    });
});
</script>
@endpush

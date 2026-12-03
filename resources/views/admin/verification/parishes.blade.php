@extends('layouts.admin')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-1">Parish Assignments &amp; Monitoring</h3>
            <p class="text-muted mb-0">Monitor registration counts per parish worldwide and assign approval staff to unassigned parishes.</p>
        </div>
        <a href="{{ route('admin.verification.staff.create') }}" class="btn btn-primary btn-round">
            <i class="fa fa-user-plus me-1"></i> Create Approval Staff
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card card-round mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.verification.parishes.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Parish Name</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search parish...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Rite</label>
                    <select name="rite_id" class="form-select form-select-sm">
                        <option value="">All Rites</option>
                        @foreach($rites as $r)
                            <option value="{{ $r->id }}" {{ request('rite_id') == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Assignment</label>
                    <select name="assignment" class="form-select form-select-sm">
                        <option value="">All Parishes</option>
                        <option value="unassigned" {{ request('assignment') === 'unassigned' ? 'selected' : '' }}>Unassigned Only</option>
                        <option value="assigned" {{ request('assignment') === 'assigned' ? 'selected' : '' }}>Assigned Only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="has_pending" value="1" id="chkHasPending" {{ request()->boolean('has_pending') ? 'checked' : '' }}>
                        <label class="form-check-label small" for="chkHasPending">Has Pending</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.verification.parishes.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-round">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Parish</th>
                        <th>Forane / Diocese / Rite</th>
                        <th>Total</th>
                        <th>Pending</th>
                        <th>Approved</th>
                        <th>Rejected</th>
                        <th>Assigned Staff</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($parishes as $p)
                        <tr>
                            <td><strong>{{ $p->name }}</strong></td>
                            <td>
                                <small class="text-muted">
                                    {{ collect([$p->forane?->name, $p->forane?->diocese?->name, $p->forane?->diocese?->rite?->name])->filter()->implode(' › ') }}
                                </small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $p->total_members_count }}</span></td>
                            <td><span class="badge bg-{{ $p->pending_count > 0 ? 'warning text-dark' : 'light text-muted' }}">{{ $p->pending_count }}</span></td>
                            <td><span class="badge bg-success">{{ $p->approved_count }}</span></td>
                            <td><span class="badge bg-danger">{{ $p->rejected_count }}</span></td>
                            <td>
                                @forelse($p->approvers as $st)
                                    <span class="badge bg-primary">{{ $st->name }}</span>
                                @empty
                                    <span class="badge bg-warning bg-opacity-25 text-dark">Unassigned</span>
                                @endforelse
                            </td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-xs btn-outline-primary btn-assign-parish"
                                        data-parish-id="{{ $p->id }}"
                                        data-parish-name="{{ $p->name }}"
                                        data-staff-ids="{{ $p->approvers->pluck('id')->implode(',') }}"
                                        data-action="{{ route('admin.verification.parishes.assign', $p) }}">
                                    <i class="fa fa-user-check me-1"></i> Assign Staff
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">No parishes found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($parishes->hasPages())
            <div class="card-footer">{{ $parishes->links() }}</div>
        @endif
    </div>
</div>

{{-- ASSIGN STAFF MODAL --}}
<div class="modal fade" id="assignParishModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="assignParishForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Assign Staff — <span id="assignParishTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-bold">Select Active Approval Staff (hold Ctrl/Cmd for multiple)</label>
                <select name="staff_ids[]" id="assignParishStaffSelect" class="form-select" multiple size="7">
                    @foreach($allStaff as $st)
                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Save Assignments</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('assignParishModal');
    const formEl = document.getElementById('assignParishForm');
    const titleEl = document.getElementById('assignParishTitle');
    const selectEl = document.getElementById('assignParishStaffSelect');

    document.querySelectorAll('.btn-assign-parish').forEach(btn => {
        btn.addEventListener('click', () => {
            formEl.action = btn.dataset.action;
            titleEl.textContent = btn.dataset.parishName;
            const ids = (btn.dataset.staffIds || '').split(',').filter(Boolean);
            Array.from(selectEl.options).forEach(opt => opt.selected = ids.includes(opt.value));
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
});
</script>
@endpush

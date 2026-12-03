@extends('layouts.admin')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-1">Member Applications</h3>
            <p class="text-muted mb-0">Review, filter, approve, reject, or reopen member registrations worldwide.</p>
        </div>
        <a href="{{ route('admin.verification.dashboard') }}" class="btn btn-light btn-round">
            <i class="fa fa-arrow-left me-1"></i> Verification Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- STATUS TABS --}}
    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach(['pending' => ['Pending', 'warning'], 'unassigned' => ['Unassigned Parishes', 'secondary'], 'approved' => ['Approved', 'success'], 'rejected' => ['Rejected', 'danger'], 'all' => ['All', 'primary']] as $key => [$label, $color])
            <a href="{{ route('admin.verification.applications', ['status' => $key]) }}"
               class="btn btn-sm btn-round {{ $status === $key ? 'btn-' . $color : 'btn-outline-' . $color }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- FILTERS --}}
    <div class="card card-round mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.verification.applications') }}" class="row g-2 align-items-end">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Search</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name, email, or phone...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Rite</label>
                    <select name="rite_id" id="filterRite" class="form-select form-select-sm">
                        <option value="">All Rites</option>
                        @foreach($rites as $r)
                            <option value="{{ $r->id }}" {{ request('rite_id') == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Diocese</label>
                    <select name="diocese_id" id="filterDiocese" class="form-select form-select-sm" data-selected="{{ request('diocese_id') }}">
                        <option value="">All Dioceses</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Forane</label>
                    <select name="forane_id" id="filterForane" class="form-select form-select-sm" data-selected="{{ request('forane_id') }}">
                        <option value="">All Foranes</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Parish</label>
                    <select name="parish_id" id="filterParish" class="form-select form-select-sm" data-selected="{{ request('parish_id') }}">
                        <option value="">All Parishes</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Approval Staff</label>
                    <select name="staff_id" class="form-select form-select-sm">
                        <option value="">All Staff</option>
                        @foreach($staffList as $s)
                            <option value="{{ $s->id }}" {{ request('staff_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3 d-flex gap-2 ms-auto">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fa fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('admin.verification.applications', ['status' => $status]) }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- APPLICATIONS TABLE --}}
    <div class="card card-round">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Applicant</th>
                        <th>Parish</th>
                        <th>Forane / Diocese</th>
                        <th>Assigned Staff</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                        @php
                            $badge = match($app->approval_status) {
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default    => 'warning text-dark',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $app->name }}</strong>
                                <small class="text-muted d-block">{{ $app->email }} &bull; {{ $app->phone }}</small>
                            </td>
                            <td>{{ $app->parish?->name ?? '—' }}</td>
                            <td>
                                <small class="d-block">{{ $app->parish?->forane?->name ?? '—' }}</small>
                                <small class="text-muted">{{ $app->parish?->forane?->diocese?->name ?? '' }}</small>
                            </td>
                            <td>
                                @if($app->parish && $app->parish->approvers->isNotEmpty())
                                    @foreach($app->parish->approvers as $st)
                                        <span class="badge bg-light text-dark border">{{ $st->name }}</span>
                                    @endforeach
                                @else
                                    <span class="badge bg-warning bg-opacity-25 text-dark">Unassigned</span>
                                @endif
                            </td>
                            <td><small>{{ $app->created_at?->format('d M Y') }}</small></td>
                            <td><span class="badge bg-{{ $badge }}">{{ ucfirst($app->approval_status ?? 'approved') }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.verification.applications.show', $app) }}" class="btn btn-xs btn-primary">
                                    <i class="fa fa-eye me-1"></i> Review
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">No applications match the current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($applications->hasPages())
            <div class="card-footer">
                {{ $applications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rite = document.getElementById('filterRite');
    const diocese = document.getElementById('filterDiocese');
    const forane = document.getElementById('filterForane');
    const parish = document.getElementById('filterParish');

    async function populate(url, sel, placeholder, selectedVal) {
        sel.innerHTML = `<option value="">Loading...</option>`;
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const items = await res.json();
            sel.innerHTML = `<option value="">${placeholder}</option>`;
            items.forEach(i => {
                const opt = new Option(i.name, String(i.id), false, String(i.id) === String(selectedVal || ''));
                sel.appendChild(opt);
            });
        } catch (e) {
            sel.innerHTML = `<option value="">${placeholder}</option>`;
        }
    }

    rite?.addEventListener('change', async () => {
        diocese.innerHTML = '<option value="">All Dioceses</option>';
        forane.innerHTML = '<option value="">All Foranes</option>';
        parish.innerHTML = '<option value="">All Parishes</option>';
        if (rite.value) await populate(`/lookups/dioceses/${rite.value}`, diocese, 'All Dioceses', diocese.dataset.selected);
    });
    diocese?.addEventListener('change', async () => {
        forane.innerHTML = '<option value="">All Foranes</option>';
        parish.innerHTML = '<option value="">All Parishes</option>';
        if (diocese.value) await populate(`/lookups/foranes/${diocese.value}`, forane, 'All Foranes', forane.dataset.selected);
    });
    forane?.addEventListener('change', async () => {
        parish.innerHTML = '<option value="">All Parishes</option>';
        if (forane.value) await populate(`/lookups/parishes/${forane.value}`, parish, 'All Parishes', parish.dataset.selected);
    });

    (async () => {
        if (rite?.value) {
            await populate(`/lookups/dioceses/${rite.value}`, diocese, 'All Dioceses', diocese.dataset.selected);
            if (diocese.dataset.selected) {
                await populate(`/lookups/foranes/${diocese.dataset.selected}`, forane, 'All Foranes', forane.dataset.selected);
                if (forane.dataset.selected) {
                    await populate(`/lookups/parishes/${forane.dataset.selected}`, parish, 'All Parishes', parish.dataset.selected);
                }
            }
        }
    })();
});
</script>
@endpush

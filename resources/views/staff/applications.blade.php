@extends('layouts.staff')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-1">{{ ucfirst($status) }} Applications</h3>
            <p class="text-muted mb-0">Showing applications strictly from your assigned parishes.</p>
        </div>
        <a href="{{ route('staff.dashboard') }}" class="btn btn-light btn-round">
            <i class="fa fa-arrow-left me-1"></i> Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach(['pending' => ['Pending', 'warning'], 'approved' => ['Approved', 'success'], 'rejected' => ['Rejected', 'danger'], 'all' => ['All', 'primary']] as $key => [$label, $color])
            <a href="{{ route('staff.applications', ['status' => $key]) }}"
               class="btn btn-sm btn-round {{ $status === $key ? 'btn-' . $color : 'btn-outline-' . $color }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="card card-round mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('staff.applications') }}" class="row g-2 align-items-end">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">Search Applicant</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name, email, or phone...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Assigned Parish</label>
                    <select name="parish_id" class="form-select form-select-sm">
                        <option value="">All Assigned Parishes</option>
                        @foreach($assignedParishes as $p)
                            <option value="{{ $p->id }}" {{ request('parish_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Submitted Date</label>
                    <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fa fa-search me-1"></i> Filter</button>
                    <a href="{{ route('staff.applications', ['status' => $status]) }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-round">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Applicant</th>
                        <th>Parish</th>
                        <th>Forane</th>
                        <th>Diocese</th>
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
                            <td>{{ $app->parish?->forane?->name ?? '—' }}</td>
                            <td>{{ $app->parish?->forane?->diocese?->name ?? '—' }}</td>
                            <td><small>{{ $app->created_at?->format('d M Y') }}</small></td>
                            <td><span class="badge bg-{{ $badge }}">{{ ucfirst($app->approval_status ?? 'pending') }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('staff.applications.show', $app) }}" class="btn btn-xs btn-primary">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No matching applications found in your assigned parishes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($applications->hasPages())
            <div class="card-footer">{{ $applications->links() }}</div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.admin')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1">Member Verification Dashboard</h3>
            <p class="text-muted mb-0">Worldwide parish-based member registration oversight, staff activity, and unassigned applications.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.verification.staff.create') }}" class="btn btn-primary btn-round">
                <i class="fa fa-user-plus me-1"></i> Create Approval Staff
            </a>
            <a href="{{ route('admin.verification.parishes.index') }}" class="btn btn-label-info btn-round">
                <i class="fas fa-church me-1"></i> Parish Assignments
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- SUMMARY CARDS --}}
    <div class="row">
        <div class="col-sm-6 col-md-3">
            <a href="{{ route('admin.verification.applications', ['status' => 'pending']) }}" class="text-decoration-none">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-hourglass-half"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Pending Applications</p>
                                    <h4 class="card-title text-warning">{{ number_format($stats['pending']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-md-3">
            <a href="{{ route('admin.verification.applications', ['status' => 'approved']) }}" class="text-decoration-none">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-user-check"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Approved Members</p>
                                    <h4 class="card-title text-success">{{ number_format($stats['approved']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-md-3">
            <a href="{{ route('admin.verification.applications', ['status' => 'rejected']) }}" class="text-decoration-none">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-danger bubble-shadow-small">
                                    <i class="fas fa-user-times"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Rejected</p>
                                    <h4 class="card-title text-danger">{{ number_format($stats['rejected']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-md-3">
            <a href="{{ route('admin.verification.applications', ['status' => 'unassigned']) }}" class="text-decoration-none">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Unassigned Parishes</p>
                                    <h4 class="card-title">{{ number_format($stats['unassigned_pending']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-6">
            <div class="card card-round p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small d-block">Registrations Received Today</span>
                        <strong class="fs-4">{{ number_format($stats['today']) }}</strong>
                    </div>
                    <span class="badge bg-primary p-2"><i class="fas fa-calendar-day"></i></span>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-round p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small d-block">Active Approval Staff</span>
                        <strong class="fs-4">{{ number_format($stats['active_staff']) }}</strong>
                    </div>
                    <a href="{{ route('admin.verification.staff.index') }}" class="btn btn-sm btn-outline-primary">Manage Staff</a>
                </div>
            </div>
        </div>
    </div>

    {{-- UNASSIGNED PARISH APPLICATIONS --}}
    @if($unassignedApplications->isNotEmpty())
        <div class="card card-round border-warning mb-4">
            <div class="card-header bg-warning bg-opacity-10 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-0 text-dark"><i class="fas fa-exclamation-circle text-warning me-2"></i>Unassigned Parish Applications</h5>
                    <small class="text-muted">These pending registrations belong to parishes with no active approval staff. Assign staff or review directly.</small>
                </div>
                <a href="{{ route('admin.verification.applications', ['status' => 'unassigned']) }}" class="btn btn-sm btn-warning">View All ({{ $stats['unassigned_pending'] }})</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Applicant</th>
                                <th>Parish / Hierarchy</th>
                                <th>Submitted</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($unassignedApplications as $app)
                                <tr>
                                    <td>
                                        <strong>{{ $app->name }}</strong>
                                        <small class="text-muted d-block">{{ $app->email }} &bull; {{ $app->phone }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $app->parish?->name ?? 'No Parish Selected' }}</strong>
                                        <small class="text-muted d-block">
                                            {{ collect([$app->parish?->forane?->name, $app->parish?->forane?->diocese?->name, $app->parish?->forane?->diocese?->rite?->name])->filter()->implode(' › ') }}
                                        </small>
                                    </td>
                                    <td>{{ $app->created_at?->format('d M Y, h:i A') }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.verification.applications.show', $app) }}" class="btn btn-xs btn-primary">Review / Assign</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        {{-- RECENT PENDING APPLICATIONS --}}
        <div class="col-md-7">
            <div class="card card-round">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Recent Pending Applications</h4>
                    <a href="{{ route('admin.verification.applications', ['status' => 'pending']) }}" class="btn btn-sm btn-link">View All &rarr;</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Applicant</th>
                                    <th>Parish</th>
                                    <th>Submitted</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentPending as $app)
                                    <tr>
                                        <td>
                                            <strong>{{ $app->name }}</strong>
                                            <small class="text-muted d-block">{{ $app->phone }}</small>
                                        </td>
                                        <td>
                                            {{ $app->parish?->name ?? '—' }}
                                            <small class="text-muted d-block">{{ $app->parish?->forane?->diocese?->name }}</small>
                                        </td>
                                        <td><small>{{ $app->created_at?->diffForHumans() }}</small></td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.verification.applications.show', $app) }}" class="btn btn-xs btn-outline-primary">Review</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">No pending applications right now.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- APPROVAL STAFF ACTIVITY --}}
        <div class="col-md-5">
            <div class="card card-round">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Approval Staff Activity</h4>
                    <a href="{{ route('admin.verification.staff.index') }}" class="btn btn-sm btn-link">Manage &rarr;</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Staff</th>
                                    <th>Parishes</th>
                                    <th>Handled</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($staffActivity as $st)
                                    <tr>
                                        <td>
                                            <strong>{{ $st->name }}</strong>
                                            <span class="badge bg-{{ $st->is_active ? 'success' : 'secondary' }} ms-1">{{ $st->is_active ? 'Active' : 'Inactive' }}</span>
                                            <small class="text-muted d-block">{{ $st->email }}</small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border">{{ $st->assigned_parishes_count }}</span></td>
                                        <td>
                                            <span class="badge bg-success" title="Approved">{{ $st->approved_handled_count }}</span>
                                            <span class="badge bg-danger" title="Rejected">{{ $st->rejected_handled_count }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">No approval staff created yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

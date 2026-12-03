@extends('layouts.staff')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1">Welcome, {{ $staff->name }}</h3>
            <p class="text-muted mb-0">Overview of member verification applications across your assigned parishes.</p>
        </div>
        <a href="{{ route('staff.applications', ['status' => 'pending']) }}" class="btn btn-primary btn-round">
            <i class="fas fa-user-clock me-1"></i> Review Pending ({{ $stats['pending'] }})
        </a>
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
            <a href="{{ route('staff.applications', ['status' => 'pending']) }}" class="text-decoration-none">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon"><div class="icon-big text-center icon-warning bubble-shadow-small"><i class="fas fa-hourglass-half"></i></div></div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Awaiting Review</p>
                                    <h4 class="card-title text-warning">{{ number_format($stats['pending']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-md-3">
            <a href="{{ route('staff.applications', ['status' => 'approved']) }}" class="text-decoration-none">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon"><div class="icon-big text-center icon-success bubble-shadow-small"><i class="fas fa-user-check"></i></div></div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Approved</p>
                                    <h4 class="card-title text-success">{{ number_format($stats['approved']) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-md-3">
            <a href="{{ route('staff.applications', ['status' => 'rejected']) }}" class="text-decoration-none">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon"><div class="icon-big text-center icon-danger bubble-shadow-small"><i class="fas fa-user-times"></i></div></div>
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
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon"><div class="icon-big text-center icon-primary bubble-shadow-small"><i class="fas fa-calendar-day"></i></div></div>
                        <div class="col col-stats ms-3 ms-sm-0">
                            <div class="numbers">
                                <p class="card-category">Received Today</p>
                                <h4 class="card-title">{{ number_format($stats['today']) }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- RECENTLY SUBMITTED APPLICATIONS --}}
        <div class="col-md-7">
            <div class="card card-round">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Recently Submitted Applications</h4>
                    <a href="{{ route('staff.applications', ['status' => 'pending']) }}" class="btn btn-sm btn-link">View All &rarr;</a>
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
                                @forelse($recentApplications as $app)
                                    <tr>
                                        <td>
                                            <strong>{{ $app->name }}</strong>
                                            <small class="text-muted d-block">{{ $app->phone }}</small>
                                        </td>
                                        <td>{{ $app->parish?->name ?? '—' }}</td>
                                        <td><small>{{ $app->created_at?->diffForHumans() }}</small></td>
                                        <td class="text-end">
                                            <a href="{{ route('staff.applications.show', $app) }}" class="btn btn-xs btn-primary">Review</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">No pending applications in your assigned parishes.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- APPLICATIONS BY ASSIGNED PARISH --}}
        <div class="col-md-5">
            <div class="card card-round">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">My Assigned Parishes</h4>
                    <a href="{{ route('staff.parishes') }}" class="btn btn-sm btn-link">All Parishes &rarr;</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Parish</th>
                                    <th class="text-center">Pending</th>
                                    <th class="text-end">Open</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($assignedParishes as $p)
                                    <tr>
                                        <td>
                                            <strong>{{ $p->name }}</strong>
                                            <small class="text-muted d-block">{{ $p->forane?->name }} &bull; {{ $p->forane?->diocese?->name }}</small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-{{ $p->pending_count > 0 ? 'warning text-dark' : 'light text-muted' }}">{{ $p->pending_count }}</span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('staff.applications', ['status' => 'pending', 'parish_id' => $p->id]) }}" class="btn btn-xs btn-outline-primary">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">No parishes have been assigned to you yet. Please contact Super Admin.</td></tr>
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

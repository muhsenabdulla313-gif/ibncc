@extends('layouts.admin')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-1">Approval Staff Management</h3>
            <p class="text-muted mb-0">Create parish verification staff accounts, manage active status, and assign parishes.</p>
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
            <form method="GET" action="{{ route('admin.verification.staff.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search staff by name, email, or phone...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fa fa-search me-1"></i> Filter</button>
                    <a href="{{ route('admin.verification.staff.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-round">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Staff Member</th>
                        <th>Assigned Parishes</th>
                        <th>Applications Handled</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffList as $st)
                        <tr>
                            <td>
                                <strong>{{ $st->name }}</strong>
                                <small class="text-muted d-block">{{ $st->email }} &bull; {{ $st->phone }}</small>
                            </td>
                            <td>
                                @if($st->assignedParishes->isEmpty())
                                    <span class="badge bg-warning bg-opacity-25 text-dark">No parishes assigned</span>
                                @else
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($st->assignedParishes->take(4) as $p)
                                            <span class="badge bg-light text-dark border">{{ $p->name }}</span>
                                        @endforeach
                                        @if($st->assigned_parishes_count > 4)
                                            <span class="badge bg-primary">+{{ $st->assigned_parishes_count - 4 }} more</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td><span class="badge bg-info">{{ $st->handled_approvals_count }}</span></td>
                            <td>
                                <span class="badge bg-{{ $st->is_active ? 'success' : 'secondary' }}">
                                    {{ $st->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.verification.staff.edit', $st) }}" class="btn btn-xs btn-outline-primary">
                                        <i class="fa fa-edit me-1"></i> Edit / Parishes
                                    </a>
                                    <form method="POST" action="{{ route('admin.verification.staff.toggle', $st) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-xs btn-outline-{{ $st->is_active ? 'warning' : 'success' }}">
                                            {{ $st->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No approval staff found. Click "Create Approval Staff" to add one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($staffList->hasPages())
            <div class="card-footer">{{ $staffList->links() }}</div>
        @endif
    </div>
</div>
@endsection

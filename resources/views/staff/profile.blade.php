@extends('layouts.staff')

@section('body')
<div class="page-inner">
    <div class="mb-3">
        <h3 class="fw-bold mb-1">My Profile</h3>
        <p class="text-muted mb-0">View your staff account details and update your password.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-5">
            <div class="card card-round">
                <div class="card-header"><h5 class="card-title mb-0">Account Summary</h5></div>
                <div class="card-body">
                    <div class="mb-2"><small class="text-muted d-block">Name</small><strong>{{ $staff->name }}</strong></div>
                    <div class="mb-2"><small class="text-muted d-block">Email</small><strong>{{ $staff->email }}</strong></div>
                    <div class="mb-2"><small class="text-muted d-block">Phone</small><strong>{{ $staff->phone }}</strong></div>
                    <div class="mb-2"><small class="text-muted d-block">Assigned Parishes</small><span class="badge bg-primary">{{ $staff->assigned_parishes_count }}</span></div>
                    <div class="mb-0"><small class="text-muted d-block">Applications Handled</small><span class="badge bg-info">{{ $staff->handled_approvals_count }}</span></div>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card card-round">
                <div class="card-header"><h5 class="card-title mb-0">Change Password</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('staff.profile.password') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">New Password</label>
                            <input type="password" name="password" class="form-control" minlength="8" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Confirm New Password</label>
                            <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

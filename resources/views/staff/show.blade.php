@extends('layouts.staff')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-1">Review Applicant — {{ $applicant->name }}</h3>
            <p class="text-muted mb-0">Verify parish membership and registration details before approving or rejecting.</p>
        </div>
        <a href="{{ route('staff.applications', ['status' => $applicant->approval_status ?? 'pending']) }}" class="btn btn-light btn-round">
            <i class="fa fa-arrow-left me-1"></i> Back to List
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php
        $badge = match($applicant->approval_status) {
            'approved' => 'success',
            'rejected' => 'danger',
            default    => 'warning text-dark',
        };
    @endphp

    <div class="card card-round mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Applicant Verification Details</h5>
            <span class="badge bg-{{ $badge }} px-3 py-2">{{ ucfirst($applicant->approval_status ?? 'pending') }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <small class="text-muted d-block">Full Name</small>
                    <strong>{{ $applicant->name }}</strong>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Registration Date</small>
                    <strong>{{ $applicant->created_at?->format('d M Y, h:i A') }}</strong>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Email</small>
                    <strong>{{ $applicant->email ?? '—' }}</strong>
                    @if($applicant->email_verified_at)
                        <span class="badge bg-success ms-1">Verified</span>
                    @endif
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Phone</small>
                    <strong>{{ $applicant->phone ?? '—' }}</strong>
                </div>
            </div>

            <hr class="my-3">
            <h6 class="fw-bold mb-3"><i class="fas fa-church text-primary me-1"></i> Church Details</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <small class="text-muted d-block">Rite</small>
                    <strong>{{ $applicant->parish?->forane?->diocese?->rite?->name ?? '—' }}</strong>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">Diocese</small>
                    <strong>{{ $applicant->parish?->forane?->diocese?->name ?? '—' }}</strong>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">Forane</small>
                    <strong>{{ $applicant->parish?->forane?->name ?? '—' }}</strong>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block">Parish</small>
                    <strong>{{ $applicant->parish?->name ?? '—' }}</strong>
                </div>
            </div>

            @if($applicant->profile && ($applicant->profile->organization || $applicant->profile->job || $applicant->presentAddress))
                <hr class="my-3">
                <h6 class="fw-bold mb-3">Profile Information</h6>
                <div class="row g-3">
                    @if($applicant->profile->job)
                        <div class="col-md-4"><small class="text-muted d-block">Profession</small><strong>{{ $applicant->profile->job->name }}</strong></div>
                    @endif
                    @if($applicant->profile->organization)
                        <div class="col-md-4"><small class="text-muted d-block">Organization</small><strong>{{ $applicant->profile->organization }}</strong></div>
                    @endif
                    @if($applicant->presentAddress)
                        <div class="col-md-4"><small class="text-muted d-block">Location</small><strong>{{ collect([$applicant->presentAddress->district?->name, $applicant->presentAddress->state?->name, $applicant->presentAddress->country?->name])->filter()->implode(', ') ?: '—' }}</strong></div>
                    @endif
                </div>
            @endif

            @if($applicant->isRejectedApproval() && $applicant->rejection_reason)
                <div class="alert alert-danger mt-4 mb-0">
                    <strong>Rejection Reason:</strong> {{ $applicant->rejection_reason }}
                </div>
            @endif
        </div>
        @if($applicant->isPendingApproval())
            <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
                <form method="POST" action="{{ route('staff.applications.approve', $applicant) }}"
                      data-confirm="Confirm approval of {{ $applicant->name }}? They will be notified and granted member access."
                      data-confirm-title="Approve Application?"
                      data-confirm-btn="Yes, Approve"
                      data-confirm-danger="false">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-check me-1"></i> APPROVE APPLICATION
                    </button>
                </form>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#staffRejectModal">
                    <i class="fa fa-times me-1"></i> REJECT APPLICATION
                </button>
            </div>
        @endif
    </div>
</div>

{{-- REJECT MODAL --}}
<div class="modal fade" id="staffRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('staff.applications.reject', $applicant) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger"><i class="fa fa-times-circle me-1"></i> Reject Application</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Rejection Reason <span class="text-danger">*</span></label>
                    <select name="reason_preset" class="form-select form-select-sm">
                        <option value="Parish details could not be verified.">Parish details could not be verified.</option>
                        <option value="Registration information is incomplete.">Registration information is incomplete.</option>
                        <option value="Unable to confirm community affiliation.">Unable to confirm community affiliation.</option>
                        <option value="Other">Other (enter explanation below)</option>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-bold">Explanation / Notes</label>
                    <textarea name="rejection_reason" rows="3" class="form-control form-control-sm" placeholder="Optional unless 'Other' is selected..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-danger">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>
@endsection

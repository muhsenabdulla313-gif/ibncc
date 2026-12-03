@extends('layouts.admin')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-1">Application Verification — {{ $applicant->name }}</h3>
            <p class="text-muted mb-0">Review submitted registration and parish details before making an approval decision.</p>
        </div>
        <a href="{{ route('admin.verification.applications', ['status' => $applicant->approval_status ?? 'pending']) }}" class="btn btn-light btn-round">
            <i class="fa fa-arrow-left me-1"></i> Back to Applications
        </a>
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

    @php
        $badge = match($applicant->approval_status) {
            'approved' => 'success',
            'rejected' => 'danger',
            default    => 'warning text-dark',
        };
    @endphp

    <div class="row">
        <div class="col-md-8">
            {{-- APPLICANT DETAILS --}}
            <div class="card card-round mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Applicant Details</h5>
                    <span class="badge bg-{{ $badge }} px-3 py-2">{{ ucfirst($applicant->approval_status ?? 'approved') }}</span>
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
                            <small class="text-muted d-block">Email Address</small>
                            <strong>{{ $applicant->email ?? '—' }}</strong>
                            @if($applicant->email_verified_at)
                                <span class="badge bg-success ms-1">Verified</span>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">Phone Number</small>
                            <strong>{{ $applicant->phone ?? '—' }}</strong>
                        </div>
                    </div>

                    <hr class="my-3">
                    <h6 class="fw-bold mb-3"><i class="fas fa-church text-primary me-1"></i> Church Hierarchy</h6>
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
                        <h6 class="fw-bold mb-3"><i class="fas fa-id-card text-primary me-1"></i> Additional Profile Information</h6>
                        <div class="row g-3">
                            @if($applicant->profile->job)
                                <div class="col-md-4">
                                    <small class="text-muted d-block">Profession</small>
                                    <strong>{{ $applicant->profile->job->name }}</strong>
                                </div>
                            @endif
                            @if($applicant->profile->organization)
                                <div class="col-md-4">
                                    <small class="text-muted d-block">Organization</small>
                                    <strong>{{ $applicant->profile->organization }}</strong>
                                </div>
                            @endif
                            @if($applicant->presentAddress)
                                <div class="col-md-4">
                                    <small class="text-muted d-block">Location</small>
                                    <strong>{{ collect([$applicant->presentAddress->district?->name, $applicant->presentAddress->state?->name, $applicant->presentAddress->country?->name])->filter()->implode(', ') ?: '—' }}</strong>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($applicant->isRejectedApproval() && $applicant->rejection_reason)
                        <div class="alert alert-danger mt-4 mb-0">
                            <strong>Rejection Reason:</strong> {{ $applicant->rejection_reason }}
                            @if($applicant->rejected_at)
                                <div class="small text-muted mt-1">Rejected on {{ $applicant->rejected_at->format('d M Y, h:i A') }} by {{ $applicant->rejector?->name ?? 'System' }}</div>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
                    @if($applicant->approval_status !== 'approved')
                        <form method="POST" action="{{ route('admin.verification.applications.approve', $applicant) }}"
                              data-confirm="Approve this member application? They will be able to log in immediately."
                              data-confirm-title="Approve Member?"
                              data-confirm-btn="Yes, Approve"
                              data-confirm-danger="false">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-check me-1"></i> APPROVE APPLICATION
                            </button>
                        </form>
                    @endif

                    @if($applicant->approval_status !== 'rejected')
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#adminRejectModal">
                            <i class="fa fa-times me-1"></i> REJECT APPLICATION
                        </button>
                    @endif

                    @if($applicant->approval_status === 'rejected')
                        <form method="POST" action="{{ route('admin.verification.applications.reopen', $applicant) }}"
                              data-confirm="Reopen this rejected application back to Pending status?"
                              data-confirm-title="Reopen Application?"
                              data-confirm-btn="Yes, Reopen"
                              data-confirm-color="#d97706"
                              data-confirm-danger="false">
                            @csrf
                            <button type="submit" class="btn btn-warning">
                                <i class="fa fa-rotate-left me-1"></i> Reopen for Reconsideration
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- AUDIT LOG --}}
            <div class="card card-round">
                <div class="card-header"><h5 class="card-title mb-0"><i class="fas fa-history text-secondary me-1"></i> Approval Audit Log</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Actor</th>
                                    <th>Transition</th>
                                    <th>Reason / Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($applicant->approvalLogs as $log)
                                    <tr>
                                        <td><small>{{ $log->created_at?->format('d M Y, h:i A') }}</small></td>
                                        <td>{{ $log->actor?->name ?? 'System' }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ ucfirst($log->previous_status ?? 'new') }}</span>
                                            &rarr;
                                            <span class="badge bg-{{ $log->new_status === 'approved' ? 'success' : ($log->new_status === 'rejected' ? 'danger' : 'warning text-dark') }}">{{ ucfirst($log->new_status) }}</span>
                                        </td>
                                        <td><small>{{ $log->reason ?? '—' }}</small></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">No review actions recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: PARISH STAFF ASSIGNMENT --}}
        <div class="col-md-4">
            <div class="card card-round">
                <div class="card-header"><h5 class="card-title mb-0">Assigned Parish Staff</h5></div>
                <div class="card-body">
                    @if($applicant->parish)
                        <p class="small text-muted mb-2">Parish: <strong>{{ $applicant->parish->name }}</strong></p>
                        @if($applicant->parish->approvers->isEmpty())
                            <div class="alert alert-warning small py-2">
                                <i class="fas fa-exclamation-triangle me-1"></i> No approval staff assigned to this parish yet.
                            </div>
                        @else
                            <ul class="list-group list-group-flush mb-3">
                                @foreach($applicant->parish->approvers as $st)
                                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>{{ $st->name }}</strong>
                                            <small class="text-muted d-block">{{ $st->email }}</small>
                                        </div>
                                        <span class="badge bg-{{ $st->is_active ? 'success' : 'secondary' }}">{{ $st->is_active ? 'Active' : 'Inactive' }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <form method="POST" action="{{ route('admin.verification.parishes.assign', $applicant->parish) }}">
                            @csrf
                            <label class="form-label small fw-bold">Assign / Update Staff for This Parish</label>
                            <select name="staff_ids[]" class="form-select form-select-sm mb-2" multiple size="5">
                                @php $assignedIds = $applicant->parish->approvers->pluck('id')->all(); @endphp
                                @foreach($allStaff as $st)
                                    <option value="{{ $st->id }}" {{ in_array($st->id, $assignedIds) ? 'selected' : '' }}>
                                        {{ $st->name }} ({{ $st->email }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mb-2">Hold Ctrl/Cmd to assign multiple staff.</small>
                            <button type="submit" class="btn btn-sm btn-primary w-100">Save Parish Assignment</button>
                        </form>
                    @else
                        <div class="text-muted small">Applicant has no parish assigned.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- REJECT MODAL --}}
<div class="modal fade" id="adminRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.verification.applications.reject', $applicant) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger"><i class="fa fa-times-circle me-1"></i> Reject Application</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Select Reason <span class="text-danger">*</span></label>
                    <select name="reason_preset" id="adminRejectPreset" class="form-select form-select-sm">
                        <option value="Parish details could not be verified.">Parish details could not be verified.</option>
                        <option value="Registration information is incomplete.">Registration information is incomplete.</option>
                        <option value="Unable to confirm community affiliation.">Unable to confirm community affiliation.</option>
                        <option value="Other">Other (enter explanation below)</option>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-bold">Additional / Custom Explanation</label>
                    <textarea name="rejection_reason" id="adminRejectReason" rows="3" class="form-control form-control-sm" placeholder="Provide clear guidance for the applicant..."></textarea>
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

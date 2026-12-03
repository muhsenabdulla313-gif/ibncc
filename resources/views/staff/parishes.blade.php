@extends('layouts.staff')

@section('body')
<div class="page-inner">
    <div class="mb-3">
        <h3 class="fw-bold mb-1">My Assigned Parishes</h3>
        <p class="text-muted mb-0">Parishes assigned to your account by Super Admin for member verification.</p>
    </div>

    <div class="card card-round">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Parish</th>
                        <th>Forane / Diocese / Rite</th>
                        <th>Total Members</th>
                        <th>Pending</th>
                        <th>Approved</th>
                        <th>Rejected</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignedParishes as $p)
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
                            <td class="text-end">
                                <a href="{{ route('staff.applications', ['status' => 'pending', 'parish_id' => $p->id]) }}" class="btn btn-xs btn-outline-primary">Review Pending</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No parishes are currently assigned to your account.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assignedParishes->hasPages())
            <div class="card-footer">{{ $assignedParishes->links() }}</div>
        @endif
    </div>
</div>
@endsection

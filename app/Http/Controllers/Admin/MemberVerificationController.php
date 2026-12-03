<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberApprovalLog;
use App\Models\Parish;
use App\Models\Rite;
use App\Models\User;
use App\Services\MemberApprovalService;
use Illuminate\Http\Request;

class MemberVerificationController extends Controller
{
    public function __construct(protected MemberApprovalService $approvalService)
    {
    }

    public function dashboard()
    {
        $memberBase = User::whereHas('role', fn ($r) => $r->where('name', 'member'));

        $stats = [
            'pending'            => (clone $memberBase)->where('approval_status', 'pending')->count(),
            'approved'           => (clone $memberBase)->where('approval_status', 'approved')->count(),
            'rejected'           => (clone $memberBase)->where('approval_status', 'rejected')->count(),
            'today'              => (clone $memberBase)->whereDate('created_at', today())->count(),
            'active_staff'       => User::approvers()->where('is_active', true)->count(),
            'unassigned_pending' => (clone $memberBase)
                ->where('approval_status', 'pending')
                ->where(function ($q) {
                    $q->whereNull('parish_id')
                      ->orWhereDoesntHave('parish.approvers', fn ($a) => $a->where('is_active', true));
                })
                ->count(),
        ];

        $recentPending = (clone $memberBase)
            ->where('approval_status', 'pending')
            ->with(['parish.forane.diocese.rite', 'parish.approvers'])
            ->latest()
            ->take(8)
            ->get();

        $unassignedApplications = (clone $memberBase)
            ->where('approval_status', 'pending')
            ->where(function ($q) {
                $q->whereNull('parish_id')
                  ->orWhereDoesntHave('parish.approvers', fn ($a) => $a->where('is_active', true));
            })
            ->with(['parish.forane.diocese.rite'])
            ->latest()
            ->take(8)
            ->get();

        $staffActivity = User::approvers()
            ->withCount([
                'assignedParishes',
                'handledApprovals as approved_handled_count' => fn ($q) => $q->where('new_status', 'approved'),
                'handledApprovals as rejected_handled_count' => fn ($q) => $q->where('new_status', 'rejected'),
            ])
            ->orderByDesc('approved_handled_count')
            ->take(8)
            ->get();

        $activeStaff = User::approvers()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.verification.dashboard', compact(
            'stats',
            'recentPending',
            'unassignedApplications',
            'staffActivity',
            'activeStaff'
        ));
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');

        $query = User::whereHas('role', fn ($r) => $r->where('name', 'member'))
            ->with(['parish.forane.diocese.rite', 'parish.approvers:id,name', 'approver:id,name', 'rejector:id,name']);

        if ($status === 'unassigned') {
            $query->where('approval_status', 'pending')
                ->where(function ($q) {
                    $q->whereNull('parish_id')
                      ->orWhereDoesntHave('parish.approvers', fn ($a) => $a->where('is_active', true));
                });
        } elseif (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('approval_status', $status);
        }

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        if ($request->filled('rite_id')) {
            $query->whereHas('parish.forane.diocese', fn ($q) => $q->where('rite_id', (int) $request->rite_id));
        }
        if ($request->filled('diocese_id')) {
            $query->whereHas('parish.forane', fn ($q) => $q->where('diocese_id', (int) $request->diocese_id));
        }
        if ($request->filled('forane_id')) {
            $query->whereHas('parish', fn ($q) => $q->where('forane_id', (int) $request->forane_id));
        }
        if ($request->filled('parish_id')) {
            $query->where('parish_id', (int) $request->parish_id);
        }
        if ($request->filled('staff_id')) {
            $staffId = (int) $request->staff_id;
            $query->whereHas('parish.approvers', fn ($q) => $q->where('users.id', $staffId));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $applications = $query->latest()->paginate(15)->withQueryString();
        $rites = Rite::orderBy('name')->get(['id', 'name']);
        $staffList = User::approvers()->orderBy('name')->get(['id', 'name']);

        return view('admin.verification.applications', compact('applications', 'status', 'rites', 'staffList'));
    }

    public function show(User $applicant)
    {
        $applicant->load([
            'role',
            'parish.forane.diocese.rite',
            'parish.approvers:id,name,email,is_active',
            'profile.job',
            'presentAddress.country',
            'presentAddress.state',
            'presentAddress.district',
            'approver:id,name',
            'rejector:id,name',
            'approvalLogs.actor:id,name',
        ]);

        $allStaff = User::approvers()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.verification.show', compact('applicant', 'allStaff'));
    }

    public function approve(User $applicant)
    {
        $admin = auth('admin')->user();
        $this->approvalService->approve($applicant, $admin);

        return back()->with('success', "Application for {$applicant->name} has been approved.");
    }

    public function reject(Request $request, User $applicant)
    {
        $data = $request->validate([
            'reason_preset'    => 'nullable|string|max:255',
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $reason = trim((string) ($data['rejection_reason'] ?? ''));
        if ($reason === '' && filled($data['reason_preset'] ?? null) && $data['reason_preset'] !== 'Other') {
            $reason = trim((string) $data['reason_preset']);
        }

        if ($reason === '') {
            return back()->withErrors(['rejection_reason' => 'Please select or enter a rejection reason.']);
        }

        $admin = auth('admin')->user();
        $this->approvalService->reject($applicant, $admin, $reason);

        return back()->with('success', "Application for {$applicant->name} has been rejected.");
    }

    public function reopen(Request $request, User $applicant)
    {
        $admin = auth('admin')->user();
        $this->approvalService->reopen($applicant, $admin, $request->input('note'));

        return back()->with('success', "Application for {$applicant->name} has been reopened for reconsideration.");
    }
}

<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Parish;
use App\Models\User;
use App\Services\MemberApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ApprovalDashboardController extends Controller
{
    public function __construct(protected MemberApprovalService $approvalService)
    {
    }

    private function assignedParishIds(User $staff): array
    {
        return $staff->assignedParishes()->pluck('parishes.id')->map(fn ($id) => (int) $id)->all();
    }

    public function dashboard(Request $request)
    {
        $staff = $request->user();
        $parishIds = $this->assignedParishIds($staff);

        $baseQuery = User::whereHas('role', fn ($r) => $r->where('name', 'member'))
            ->whereIn('parish_id', empty($parishIds) ? [0] : $parishIds);

        $stats = [
            'pending'  => (clone $baseQuery)->where('approval_status', 'pending')->count(),
            'approved' => (clone $baseQuery)->where('approval_status', 'approved')->count(),
            'rejected' => (clone $baseQuery)->where('approval_status', 'rejected')->count(),
            'today'    => (clone $baseQuery)->whereDate('created_at', today())->count(),
        ];

        $recentApplications = (clone $baseQuery)
            ->with(['parish.forane.diocese.rite'])
            ->where('approval_status', 'pending')
            ->latest()
            ->take(10)
            ->get();

        $assignedParishes = $staff->assignedParishes()
            ->with(['forane.diocese.rite'])
            ->withCount([
                'users as pending_count'  => fn ($q) => $q->where('approval_status', 'pending')->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as approved_count' => fn ($q) => $q->where('approval_status', 'approved')->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as rejected_count' => fn ($q) => $q->where('approval_status', 'rejected')->whereHas('role', fn ($r) => $r->where('name', 'member')),
            ])
            ->orderByDesc('pending_count')
            ->orderBy('name')
            ->get();

        return view('staff.dashboard', compact('staff', 'stats', 'recentApplications', 'assignedParishes'));
    }

    public function applications(Request $request)
    {
        $staff = $request->user();
        $parishIds = $this->assignedParishIds($staff);
        $status = $request->input('status', 'pending');

        $query = User::whereHas('role', fn ($r) => $r->where('name', 'member'))
            ->whereIn('parish_id', empty($parishIds) ? [0] : $parishIds)
            ->with(['parish.forane.diocese.rite']);

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('approval_status', $status);
        }

        if ($request->filled('parish_id')) {
            $pid = (int) $request->parish_id;
            if (in_array($pid, $parishIds, true)) {
                $query->where('parish_id', $pid);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $applications = $query->latest()->paginate(15)->withQueryString();
        $assignedParishes = $staff->assignedParishes()->orderBy('name')->get(['parishes.id', 'parishes.name']);

        return view('staff.applications', compact('staff', 'applications', 'status', 'assignedParishes'));
    }

    public function show(Request $request, User $applicant)
    {
        $staff = $request->user();
        $this->approvalService->authorizeReviewer($staff, $applicant);

        $applicant->load([
            'parish.forane.diocese.rite',
            'profile.job',
            'presentAddress.country',
            'presentAddress.state',
            'presentAddress.district',
            'approvalLogs.actor:id,name',
        ]);

        return view('staff.show', compact('staff', 'applicant'));
    }

    public function approve(Request $request, User $applicant)
    {
        $this->approvalService->approve($applicant, $request->user());

        return redirect()->route('staff.applications', ['status' => 'pending'])
            ->with('success', "Application for {$applicant->name} has been approved.");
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

        $this->approvalService->reject($applicant, $request->user(), $reason);

        return redirect()->route('staff.applications', ['status' => 'pending'])
            ->with('success', "Application for {$applicant->name} has been rejected.");
    }

    public function parishes(Request $request)
    {
        $staff = $request->user();
        $assignedParishes = $staff->assignedParishes()
            ->with(['forane.diocese.rite'])
            ->withCount([
                'users as total_members_count' => fn ($q) => $q->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as pending_count'       => fn ($q) => $q->where('approval_status', 'pending')->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as approved_count'      => fn ($q) => $q->where('approval_status', 'approved')->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as rejected_count'      => fn ($q) => $q->where('approval_status', 'rejected')->whereHas('role', fn ($r) => $r->where('name', 'member')),
            ])
            ->orderBy('name')
            ->paginate(20);

        return view('staff.parishes', compact('staff', 'assignedParishes'));
    }

    public function profile(Request $request)
    {
        $staff = $request->user()->loadCount(['assignedParishes', 'handledApprovals']);
        return view('staff.profile', compact('staff'));
    }

    public function updateProfile(Request $request)
    {
        $staff = $request->user();

        $data = $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|max:64|confirmed',
        ]);

        if (!Hash::check($data['current_password'], $staff->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $staff->update(['password' => $data['password']]);

        return back()->with('success', 'Password updated successfully.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login', ['tab' => 'staff']);
    }
}

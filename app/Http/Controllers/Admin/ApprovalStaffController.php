<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Parish;
use App\Models\Rite;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApprovalStaffController extends Controller
{
    private function approverRoleId(): int
    {
        $role = Role::firstOrCreate(['name' => 'approver'], ['label' => 'Approval Staff']);
        return (int) $role->id;
    }

    public function index(Request $request)
    {
        $query = User::approvers()
            ->with(['assignedParishes.forane.diocese.rite'])
            ->withCount(['assignedParishes', 'handledApprovals'])
            ->latest();

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $staffList = $query->paginate(15)->withQueryString();

        return view('admin.verification.staff.index', compact('staffList'));
    }

    public function create()
    {
        $rites = Rite::orderBy('name')->get(['id', 'name']);

        return view('admin.verification.staff.form', [
            'staff'            => null,
            'rites'            => $rites,
            'assignedParishes' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:120',
            'email'        => 'required|email|max:255|unique:users,email',
            'phone'        => 'required|string|max:20|unique:users,phone',
            'password'     => 'required|string|min:8|max:64',
            'is_active'    => 'nullable|boolean',
            'parish_ids'   => 'nullable|array',
            'parish_ids.*' => 'integer|exists:parishes,id',
        ]);

        $phone = preg_replace('/\D+/', '', $data['phone']);
        if (strlen($phone) > 10) {
            $phone = substr($phone, -10);
        }

        DB::transaction(function () use ($data, $phone, $request) {
            $staff = User::create([
                'role_id'           => $this->approverRoleId(),
                'approval_status'   => 'approved',
                'is_active'         => $request->boolean('is_active', true),
                'name'              => trim($data['name']),
                'email'             => strtolower(trim($data['email'])),
                'phone'             => $phone,
                'email_verified_at' => now(),
                'password'          => $data['password'],
            ]);

            $parishIds = array_values(array_unique(array_map('intval', $data['parish_ids'] ?? [])));
            $staff->assignedParishes()->sync($parishIds);
        });

        return redirect()->route('admin.verification.staff.index')
            ->with('success', 'Approval staff account created and parishes assigned.');
    }

    public function edit(User $staff)
    {
        abort_unless($staff->isApprover(), 404);

        $staff->load('assignedParishes.forane.diocese.rite');
        $rites = Rite::orderBy('name')->get(['id', 'name']);

        return view('admin.verification.staff.form', [
            'staff'            => $staff,
            'rites'            => $rites,
            'assignedParishes' => $staff->assignedParishes,
        ]);
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($staff->isApprover(), 404);

        $data = $request->validate([
            'name'         => 'required|string|max:120',
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone'        => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($staff->id)],
            'password'     => 'nullable|string|min:8|max:64',
            'is_active'    => 'nullable|boolean',
            'parish_ids'   => 'nullable|array',
            'parish_ids.*' => 'integer|exists:parishes,id',
        ]);

        $phone = preg_replace('/\D+/', '', $data['phone']);
        if (strlen($phone) > 10) {
            $phone = substr($phone, -10);
        }

        DB::transaction(function () use ($staff, $data, $phone, $request) {
            $payload = [
                'name'      => trim($data['name']),
                'email'     => strtolower(trim($data['email'])),
                'phone'     => $phone,
                'is_active' => $request->boolean('is_active', false),
            ];

            if (filled($data['password'] ?? null)) {
                $payload['password'] = $data['password'];
            }

            $staff->update($payload);

            $parishIds = array_values(array_unique(array_map('intval', $data['parish_ids'] ?? [])));
            $staff->assignedParishes()->sync($parishIds);
        });

        return redirect()->route('admin.verification.staff.index')
            ->with('success', 'Approval staff details and parish assignments updated.');
    }

    public function toggleActive(User $staff)
    {
        abort_unless($staff->isApprover(), 404);

        $staff->update(['is_active' => !$staff->is_active]);

        return back()->with('success', $staff->name . ' is now ' . ($staff->is_active ? 'Active' : 'Inactive') . '.');
    }

    /**
     * Parish-wise monitoring & staff assignment management.
     */
    public function parishes(Request $request)
    {
        $query = Parish::with(['forane.diocese.rite', 'approvers:id,name,email,is_active'])
            ->withCount([
                'users as total_members_count' => fn ($q) => $q->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as pending_count' => fn ($q) => $q->where('approval_status', 'pending')->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as approved_count' => fn ($q) => $q->where('approval_status', 'approved')->whereHas('role', fn ($r) => $r->where('name', 'member')),
                'users as rejected_count' => fn ($q) => $q->where('approval_status', 'rejected')->whereHas('role', fn ($r) => $r->where('name', 'member')),
            ]);

        if ($request->filled('rite_id')) {
            $query->whereHas('forane.diocese', fn ($q) => $q->where('rite_id', (int) $request->rite_id));
        }
        if ($request->filled('diocese_id')) {
            $query->whereHas('forane', fn ($q) => $q->where('diocese_id', (int) $request->diocese_id));
        }
        if ($request->filled('forane_id')) {
            $query->where('forane_id', (int) $request->forane_id);
        }
        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where('name', 'like', "%{$term}%");
        }
        if ($request->input('assignment') === 'unassigned') {
            $query->whereDoesntHave('approvers');
        } elseif ($request->input('assignment') === 'assigned') {
            $query->whereHas('approvers');
        }
        if ($request->boolean('has_pending')) {
            $query->whereHas('users', fn ($q) => $q->where('approval_status', 'pending')->whereHas('role', fn ($r) => $r->where('name', 'member')));
        }

        $parishes = $query->orderByDesc('pending_count')->orderBy('name')->paginate(20)->withQueryString();
        $rites = Rite::orderBy('name')->get(['id', 'name']);
        $allStaff = User::approvers()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.verification.parishes', compact('parishes', 'rites', 'allStaff'));
    }

    /**
     * Assign one or more approval staff members to a specific parish.
     */
    public function assignParishStaff(Request $request, Parish $parish)
    {
        $data = $request->validate([
            'staff_ids'   => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        // Ensure only valid approver accounts can be attached
        $validStaffIds = User::approvers()
            ->whereIn('id', $data['staff_ids'] ?? [])
            ->pluck('id')
            ->all();

        $parish->approvers()->sync($validStaffIds);

        return back()->with('success', "Updated staff assignments for {$parish->name}.");
    }
}

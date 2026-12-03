<?php

use App\Models\Diocese;
use App\Models\Forane;
use App\Models\MemberApprovalLog;
use App\Models\Parish;
use App\Models\Rite;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Mail::fake();
    DB::beginTransaction();
});

afterEach(function () {
    DB::rollBack();
});

it('enforces pending registration, blocks unapproved login/networking, scopes staff by parish, and logs approval/rejection/reopen', function () {
    $adminRole    = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
    $memberRole   = Role::firstOrCreate(['name' => 'member'], ['label' => 'Member']);
    $approverRole = Role::firstOrCreate(['name' => 'approver'], ['label' => 'Approval Staff']);

    $rite    = Rite::create(['name' => 'Test Rite ' . uniqid()]);
    $diocese = Diocese::create(['rite_id' => $rite->id, 'name' => 'Test Diocese ' . uniqid()]);
    $forane  = Forane::create(['diocese_id' => $diocese->id, 'name' => 'Test Forane ' . uniqid()]);
    $parishA = Parish::create(['forane_id' => $forane->id, 'name' => 'Parish A ' . uniqid()]);
    $parishB = Parish::create(['forane_id' => $forane->id, 'name' => 'Parish B ' . uniqid()]);
    $parishC = Parish::create(['forane_id' => $forane->id, 'name' => 'Parish C Unassigned ' . uniqid()]);

    $admin = User::create([
        'role_id' => $adminRole->id,
        'approval_status' => 'approved',
        'is_active' => true,
        'name' => 'Super Admin',
        'email' => 'superadmin_' . uniqid() . '@example.com',
        'phone' => '990000' . rand(1000, 9999),
        'password' => 'Secret123!',
    ]);

    // 1. Register new applicant in Parish A
    $emailA = 'applicant_a_' . uniqid() . '@example.com';
    $phoneA = '981000' . rand(1000, 9999);
    Cache::put('reg_email_verified:' . md5(strtolower($emailA)), true, now()->addMinutes(30));

    $regRes = $this->postJson(route('register.store'), [
        'name'      => 'Applicant A',
        'parish_id' => $parishA->id,
        'phone'     => $phoneA,
        'email'     => $emailA,
        'password'  => 'Pass1234',
        'confirm'   => 'Pass1234',
    ]);

    $regRes->assertStatus(201)
        ->assertJsonPath('approval_status', 'pending')
        ->assertJsonPath('redirect', route('register.pending'));

    $this->assertGuest('web');

    $applicantA = User::where('email', $emailA)->firstOrFail();
    expect($applicantA->approval_status)->toBe('pending');
    expect($applicantA->parish_id)->toBe($parishA->id);

    // 2. Pending applicant cannot log in
    $this->postJson(route('login.submit'), [
        'phone'    => $phoneA,
        'password' => 'Pass1234',
    ])->assertStatus(422)
      ->assertJsonValidationErrors(['phone']);

    // 3. Pending applicant cannot access Networking even if session forced
    $this->actingAs($applicantA, 'web')
        ->get(route('network'))
        ->assertRedirect(route('register.pending'));

    // 4. Super Admin creates Approval Staff assigned to Parish A and Parish B (NOT Parish C)
    $staffEmail = 'staff_' . uniqid() . '@example.com';
    $staffPhone = '982000' . rand(1000, 9999);
    $this->actingAs($admin, 'admin')
        ->post(route('admin.verification.staff.store'), [
            'name'       => 'John Approver',
            'email'      => $staffEmail,
            'phone'      => $staffPhone,
            'password'   => 'StaffPass123!',
            'is_active'  => 1,
            'parish_ids' => [$parishA->id, $parishB->id],
        ])
        ->assertRedirect(route('admin.verification.staff.index'));

    $staff = User::where('email', $staffEmail)->firstOrFail();
    expect($staff->isApprover())->toBeTrue();
    expect($staff->canManageParish($parishA->id))->toBeTrue();
    expect($staff->canManageParish($parishC->id))->toBeFalse();

    // 5. Staff login redirects to /staff/dashboard
    $this->postJson(route('login.submit'), [
        'phone'    => $staffPhone,
        'password' => 'StaffPass123!',
    ])->assertOk()
      ->assertJsonPath('redirect', route('staff.dashboard'));

    // 6. Create pending applicant in Parish C (unassigned to this staff)
    $applicantC = User::create([
        'role_id'         => $memberRole->id,
        'approval_status' => 'pending',
        'is_active'       => true,
        'parish_id'       => $parishC->id,
        'name'            => 'Applicant C',
        'email'           => 'applicant_c_' . uniqid() . '@example.com',
        'phone'           => '983000' . rand(1000, 9999),
        'password'        => 'Pass1234',
    ]);

    // Staff CANNOT view or approve Parish C applicant (403)
    $this->actingAs($staff, 'web')
        ->get(route('staff.applications.show', $applicantC))
        ->assertStatus(403);

    $this->actingAs($staff, 'web')
        ->post(route('staff.applications.approve', $applicantC))
        ->assertStatus(403);

    // 7. Staff CAN approve Parish A applicant
    $this->actingAs($staff, 'web')
        ->post(route('staff.applications.approve', $applicantA))
        ->assertRedirect(route('staff.applications', ['status' => 'pending']));

    $applicantA->refresh();
    expect($applicantA->approval_status)->toBe('approved');
    expect($applicantA->approved_by)->toBe($staff->id);
    expect(MemberApprovalLog::where('user_id', $applicantA->id)->where('new_status', 'approved')->exists())->toBeTrue();

    // Approved applicant can now log in
    $this->postJson(route('login.submit'), [
        'phone'    => $phoneA,
        'password' => 'Pass1234',
    ])->assertOk();

    // 8. Staff rejects Parish B applicant with reason
    $applicantB = User::create([
        'role_id'         => $memberRole->id,
        'approval_status' => 'pending',
        'is_active'       => true,
        'parish_id'       => $parishB->id,
        'name'            => 'Applicant B',
        'email'           => 'applicant_b_' . uniqid() . '@example.com',
        'phone'           => '984000' . rand(1000, 9999),
        'password'        => 'Pass1234',
    ]);

    $this->actingAs($staff, 'web')
        ->post(route('staff.applications.reject', $applicantB), [
            'rejection_reason' => 'Parish details could not be verified.',
        ])
        ->assertRedirect(route('staff.applications', ['status' => 'pending']));

    $applicantB->refresh();
    expect($applicantB->approval_status)->toBe('rejected');
    expect($applicantB->rejection_reason)->toBe('Parish details could not be verified.');

    // Rejected applicant cannot log in
    $this->postJson(route('login.submit'), [
        'phone'    => $applicantB->phone,
        'password' => 'Pass1234',
    ])->assertStatus(422);

    // 9. Super Admin can reopen rejected applicant & approve unassigned Parish C applicant
    $this->actingAs($admin, 'admin')
        ->post(route('admin.verification.applications.reopen', $applicantB))
        ->assertRedirect();
    expect($applicantB->fresh()->approval_status)->toBe('pending');

    $this->actingAs($admin, 'admin')
        ->post(route('admin.verification.applications.approve', $applicantC))
        ->assertRedirect();
    expect($applicantC->fresh()->approval_status)->toBe('approved');
});

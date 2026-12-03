<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    DB::beginTransaction();
});

afterEach(function () {
    DB::rollBack();
});

function makeAuthUsers(): array
{
    $adminRole    = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
    $memberRole   = Role::firstOrCreate(['name' => 'member'], ['label' => 'Member']);
    $approverRole = Role::firstOrCreate(['name' => 'approver'], ['label' => 'Approval Staff']);

    $admin = User::create([
        'role_id'         => $adminRole->id,
        'approval_status' => 'approved',
        'is_active'       => true,
        'name'            => 'Toggle Admin',
        'email'           => 't_admin_' . uniqid() . '@example.com',
        'phone'           => '991100' . rand(1000, 9999),
        'password'        => 'AdminPass123!',
    ]);

    $activeStaff = User::create([
        'role_id'         => $approverRole->id,
        'approval_status' => 'approved',
        'is_active'       => true,
        'name'            => 'Active Staff',
        'email'           => 't_staff_' . uniqid() . '@example.com',
        'phone'           => '992200' . rand(1000, 9999),
        'password'        => 'StaffPass123!',
    ]);

    $inactiveStaff = User::create([
        'role_id'         => $approverRole->id,
        'approval_status' => 'approved',
        'is_active'       => false,
        'name'            => 'Inactive Staff',
        'email'           => 't_istaff_' . uniqid() . '@example.com',
        'phone'           => '993300' . rand(1000, 9999),
        'password'        => 'StaffPass123!',
    ]);

    $member = User::create([
        'role_id'         => $memberRole->id,
        'approval_status' => 'approved',
        'is_active'       => true,
        'name'            => 'Normal Member',
        'email'           => 't_member_' . uniqid() . '@example.com',
        'phone'           => '994400' . rand(1000, 9999),
        'password'        => 'MemberPass123!',
    ]);

    return compact('admin', 'activeStaff', 'inactiveStaff', 'member');
}

it('renders Admin/Staff toggle on /admin/login and handles Admin login and logout', function () {
    ['admin' => $admin] = makeAuthUsers();

    // Toggle UI present on /admin/login
    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee('Admin Login')
        ->assertSee('Staff Login');

    // 1. Admin login with invalid credentials fails
    $this->post(route('admin.login.submit'), [
        'login_type' => 'admin',
        'email'      => $admin->email,
        'password'   => 'WrongPassword',
    ])->assertSessionHasErrors('email');
    expect(Auth::guard('admin')->check())->toBeFalse();

    // 2. Admin login with valid credentials succeeds
    $this->post(route('admin.login.submit'), [
        'login_type' => 'admin',
        'email'      => $admin->email,
        'password'   => 'AdminPass123!',
    ])->assertRedirect(route('admin.dashboard'));
    expect(Auth::guard('admin')->check())->toBeTrue();

    // 3. Admin logout works and redirects to /admin/login
    $this->actingAs($admin, 'admin')
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin.login'));
    expect(Auth::guard('admin')->check())->toBeFalse();
});

it('authenticates active Staff via email or phone, blocks inactive/non-staff, isolates admin routes, and logs out Staff cleanly', function () {
    ['admin' => $admin, 'activeStaff' => $staff, 'inactiveStaff' => $inactive, 'member' => $member] = makeAuthUsers();

    // Direct access to /staff/dashboard without auth redirects to /admin/login?tab=staff
    $this->get(route('staff.dashboard'))
        ->assertRedirect(route('admin.login', ['tab' => 'staff']));

    // Invalid staff credentials rejected
    $this->post(route('admin.login.submit'), [
        'login_type'  => 'staff',
        'staff_login' => $staff->email,
        'password'    => 'WrongPass!',
    ])->assertSessionHasErrors('staff_login');
    expect(Auth::guard('web')->check())->toBeFalse();

    // Inactive staff rejected
    $this->post(route('admin.login.submit'), [
        'login_type'  => 'staff',
        'staff_login' => $inactive->email,
        'password'    => 'StaffPass123!',
    ])->assertSessionHasErrors('staff_login');
    expect(Auth::guard('web')->check())->toBeFalse();

    // Admin cannot log in through Staff Login toggle
    $this->post(route('admin.login.submit'), [
        'login_type'  => 'staff',
        'staff_login' => $admin->email,
        'password'    => 'AdminPass123!',
    ])->assertSessionHasErrors('staff_login');

    // Normal Member cannot log in through Staff Login toggle or access /staff/dashboard
    $this->post(route('admin.login.submit'), [
        'login_type'  => 'staff',
        'staff_login' => $member->email,
        'password'    => 'MemberPass123!',
    ])->assertSessionHasErrors('staff_login');

    $this->actingAs($member, 'web')
        ->get(route('staff.dashboard'))
        ->assertStatus(403);
    Auth::guard('web')->logout();

    // Active Staff login via EMAIL succeeds -> redirects to /staff/dashboard
    $this->post(route('admin.login.submit'), [
        'login_type'  => 'staff',
        'staff_login' => $staff->email,
        'password'    => 'StaffPass123!',
    ])->assertRedirect(route('staff.dashboard'));
    expect(Auth::guard('web')->id())->toBe($staff->id);
    expect(Auth::guard('admin')->check())->toBeFalse();

    // Staff cannot access Admin dashboard or Admin routes
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'));
    $this->get(route('admin.verification.staff.index'))
        ->assertRedirect(route('admin.login'));

    // Staff logout works and redirects to /admin/login?tab=staff
    $this->post(route('staff.logout'))
        ->assertRedirect(route('admin.login', ['tab' => 'staff']));
    expect(Auth::guard('web')->check())->toBeFalse();

    // Active Staff login via PHONE also succeeds
    $this->post(route('admin.login.submit'), [
        'login_type'  => 'staff',
        'staff_login' => $staff->phone,
        'password'    => 'StaffPass123!',
    ])->assertRedirect(route('staff.dashboard'));
    expect(Auth::guard('web')->id())->toBe($staff->id);
    Auth::guard('web')->logout();

    // Existing /login route (POST /login) still works for approved Members unchanged
    $this->postJson(route('login.submit'), [
        'phone'    => $member->phone,
        'password' => 'MemberPass123!',
    ])->assertOk();
    expect(Auth::guard('web')->id())->toBe($member->id);
});

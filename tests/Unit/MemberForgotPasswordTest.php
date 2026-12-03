<?php

use App\Http\Controllers\Auth\PasswordResetController;
use App\Models\Role;
use App\Models\User;
use App\Notifications\MemberResetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    DB::beginTransaction();
});

afterEach(function () {
    DB::rollBack();
});

it('handles forgot password requests safely, resets member passwords securely, enforces expiry/single-use, and preserves parish approval', function () {
    Notification::fake();

    $memberRole   = Role::firstOrCreate(['name' => 'member'], ['label' => 'Member']);
    $adminRole    = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
    $approverRole = Role::firstOrCreate(['name' => 'approver'], ['label' => 'Approval Staff']);

    $approvedMember = User::create([
        'role_id'         => $memberRole->id,
        'approval_status' => 'approved',
        'is_active'       => true,
        'name'            => 'Reset Member',
        'email'           => 'reset_mem_' . uniqid() . '@example.com',
        'phone'           => '971100' . rand(1000, 9999),
        'password'        => 'OldPass123!',
    ]);

    $pendingMember = User::create([
        'role_id'         => $memberRole->id,
        'approval_status' => 'pending',
        'is_active'       => true,
        'name'            => 'Pending Reset Member',
        'email'           => 'pending_mem_' . uniqid() . '@example.com',
        'phone'           => '972200' . rand(1000, 9999),
        'password'        => 'OldPass123!',
    ]);

    $admin = User::create([
        'role_id'         => $adminRole->id,
        'approval_status' => 'approved',
        'is_active'       => true,
        'name'            => 'Protected Admin',
        'email'           => 'prot_admin_' . uniqid() . '@example.com',
        'phone'           => '973300' . rand(1000, 9999),
        'password'        => 'AdminPass123!',
    ]);

    // 1. Invalid email format -> 422
    $this->postJson(route('password.email'), ['email' => 'not-an-email'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    // 2. Unregistered email -> generic 200 message (no account enumeration), NO email sent
    $this->postJson(route('password.email'), ['email' => 'nobody_' . uniqid() . '@example.com'])
        ->assertOk()
        ->assertJsonPath('message', PasswordResetController::GENERIC_SENT_MESSAGE);
    Notification::assertNothingSent();

    // 3. Admin email -> generic 200 message, NO reset sent to Admin
    $this->postJson(route('password.email'), ['email' => $admin->email])
        ->assertOk()
        ->assertJsonPath('message', PasswordResetController::GENERIC_SENT_MESSAGE);
    Notification::assertNothingSent();

    // 4. Registered member email -> sends MemberResetPasswordNotification
    $capturedToken = null;
    $this->postJson(route('password.email'), ['email' => $approvedMember->email])
        ->assertOk()
        ->assertJsonPath('message', PasswordResetController::GENERIC_SENT_MESSAGE);

    Notification::assertSentTo($approvedMember, MemberResetPasswordNotification::class, function ($notification) use (&$capturedToken) {
        $capturedToken = $notification->token;
        return filled($capturedToken);
    });
    expect($capturedToken)->not->toBeNull();

    // 5. Reset form renders cleanly
    $this->get(route('password.reset', ['token' => $capturedToken, 'email' => $approvedMember->email]))
        ->assertOk()
        ->assertSee('Reset Your Password');

    // 6. Password confirmation mismatch -> rejected
    $this->post(route('password.update.reset'), [
        'token'                 => $capturedToken,
        'email'                 => $approvedMember->email,
        'password'              => 'NewPass123!',
        'password_confirmation' => 'Mismatch999!',
    ])->assertSessionHasErrors('password');

    // 7. Valid reset -> updates password, rotates remember_token, invalidates sessions, redirects with popup
    $oldRemember = $approvedMember->remember_token;
    $this->post(route('password.update.reset'), [
        'token'                 => $capturedToken,
        'email'                 => $approvedMember->email,
        'password'              => 'NewPass123!',
        'password_confirmation' => 'NewPass123!',
    ])->assertRedirect('/#login')
      ->assertSessionHas('swal_popup');

    $approvedMember->refresh();
    expect(Hash::check('NewPass123!', $approvedMember->password))->toBeTrue();
    expect(Hash::check('OldPass123!', $approvedMember->password))->toBeFalse();
    expect($approvedMember->remember_token)->not->toBe($oldRemember);
    expect($approvedMember->approval_status)->toBe('approved');
    $this->assertGuest('web');

    // 8. Reusing the same token fails (single-use)
    $this->post(route('password.update.reset'), [
        'token'                 => $capturedToken,
        'email'                 => $approvedMember->email,
        'password'              => 'AnotherPass123!',
        'password_confirmation' => 'AnotherPass123!',
    ])->assertSessionHasErrors('email');

    // 9. Login fails with old password and succeeds with new password
    $this->postJson(route('login.submit'), [
        'phone'    => $approvedMember->phone,
        'password' => 'OldPass123!',
    ])->assertStatus(422);

    $this->postJson(route('login.submit'), [
        'phone'    => $approvedMember->phone,
        'password' => 'NewPass123!',
    ])->assertOk();
    $this->post(route('logout'));

    // 10. Expired token (> 60 minutes old) is rejected
    $expiredToken = Password::broker()->createToken($approvedMember);
    DB::table('password_reset_tokens')
        ->where('email', $approvedMember->email)
        ->update(['created_at' => now()->subMinutes(120)]);

    $this->post(route('password.update.reset'), [
        'token'                 => $expiredToken,
        'email'                 => $approvedMember->email,
        'password'              => 'ExpiredTry123!',
        'password_confirmation' => 'ExpiredTry123!',
    ])->assertSessionHasErrors('email');

    // 11. Pending member resetting password retains pending status and STILL cannot log in
    $pendingToken = Password::broker()->createToken($pendingMember);
    $this->post(route('password.update.reset'), [
        'token'                 => $pendingToken,
        'email'                 => $pendingMember->email,
        'password'              => 'PendingNew123!',
        'password_confirmation' => 'PendingNew123!',
    ])->assertRedirect('/#login');

    $pendingMember->refresh();
    expect($pendingMember->approval_status)->toBe('pending');
    expect(Hash::check('PendingNew123!', $pendingMember->password))->toBeTrue();

    $this->postJson(route('login.submit'), [
        'phone'    => $pendingMember->phone,
        'password' => 'PendingNew123!',
    ])->assertStatus(422);
});

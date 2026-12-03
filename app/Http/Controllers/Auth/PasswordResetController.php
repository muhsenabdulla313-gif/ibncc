<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public const GENERIC_SENT_MESSAGE = 'If an account exists with this email address, you will receive a password reset link shortly. Please check your inbox.';

    /**
     * Send a password reset link email (supports both AJAX modal and standard form).
     * Never leaks whether an email is registered (prevents account enumeration).
     */
    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Please enter your registered email address.',
            'email.email'    => 'Please enter a valid email address.',
        ]);

        $email = Str::lower(trim($data['email']));

        // Scope strictly to normal member accounts (do not interfere with Admin or Approval Staff)
        $user = User::with('role')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereHas('role', fn ($q) => $q->where('name', 'member'))
            ->first();

        if ($user) {
            try {
                $token = Password::broker()->createToken($user);
                $user->sendPasswordResetNotification($token);
            } catch (\Throwable $e) {
                report($e);

                $failMsg = 'Unable to send the password reset email right now. Please try again later.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $failMsg], 500);
                }

                return back()->withInput()->withErrors(['email' => $failMsg]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => self::GENERIC_SENT_MESSAGE,
            ]);
        }

        return back()->with('status', self::GENERIC_SENT_MESSAGE);
    }

    /**
     * Display the Reset Password form when the user opens the emailed link.
     */
    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Validate token and update the member's password securely.
     * Preserves parish approval_status, invalidates existing sessions & remember tokens,
     * and does NOT auto-authenticate unapproved/pending/rejected accounts.
     */
    public function reset(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $request->validate([
            'token'    => ['required', 'string'],
            'email'    => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:64', 'confirmed'],
        ], [
            'password.confirmed' => 'Passwords do not match.',
            'password.min'       => 'Password must be at least 6 characters.',
        ]);

        // Ensure reset only applies to member accounts (never Admin or Approval Staff)
        $target = User::with('role')->whereRaw('LOWER(email) = ?', [$request->input('email')])->first();
        if ($target && !$target->isMember()) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'This password reset link is invalid or has expired.',
            ]);
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                // Hash password and rotate remember_token; NEVER alter approval_status or role_id
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Invalidate all existing authenticated sessions for this user
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => __($status),
            ]);
        }

        $successMessage = 'Your password has been reset successfully. You can now log in using your new password.';

        return redirect('/#login')->with('swal_popup', [
            'type'    => 'success',
            'title'   => 'Password Reset Successful',
            'message' => $successMessage,
        ]);
    }
}

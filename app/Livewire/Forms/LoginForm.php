<?php

namespace App\Livewire\Forms;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only(['email', 'password']), $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'form.email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user()?->loadMissing('role');

        if ($user && $user->isApprover() && ! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'form.email' => 'Your staff account has been deactivated. Please contact the administration.',
            ]);
        }

        if ($user && ! $user->isAdmin() && ! $user->isApprover()) {
            if ($user->isPendingApproval()) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'form.email' => 'Your account is awaiting approval. Please wait until your parish verification is completed.',
                ]);
            }
            if ($user->isRejectedApproval()) {
                $reason = $user->rejection_reason;
                Auth::logout();
                $msg = 'Your registration could not be approved. Please contact the administration for assistance.';
                if (filled($reason)) {
                    $msg .= ' Reason: ' . $reason;
                }
                throw ValidationException::withMessages([
                    'form.email' => $msg,
                ]);
            }
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}

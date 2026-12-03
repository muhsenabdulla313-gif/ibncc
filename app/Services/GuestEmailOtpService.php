<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class GuestEmailOtpService
{
    public const OTP_TTL_MINUTES = 5;
    public const RESEND_COOLDOWN_SECONDS = 30;
    public const MAX_ATTEMPTS = 5;
    public const VERIFIED_TTL_MINUTES = 30;

    /**
     * Normalize email for consistent storage, comparison, and linking.
     */
    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Generate, hash, cache, and email a 6-digit OTP bound to the checkout session and email.
     *
     * @return array{ok: bool, status: int, message: string, cooldown?: int, expires_in?: int}
     */
    public function sendOtp(string $sessionId, string $email): array
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $otpKey = $this->otpKey($sessionId);
        $cooldownKey = $this->cooldownKey($sessionId);

        if (Cache::has($cooldownKey)) {
            $expiresAt = (int) Cache::get($cooldownKey);
            $remaining = max(1, $expiresAt - now()->timestamp);
            return [
                'ok' => false,
                'status' => 429,
                'message' => "Please wait {$remaining} seconds before requesting another OTP.",
                'cooldown' => $remaining,
            ];
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::OTP_TTL_MINUTES);

        // Clear any prior verified email for this session when a new OTP is requested
        $this->clearVerification($sessionId);

        Cache::put($otpKey, [
            'email' => $normalizedEmail,
            'hash' => Hash::make($otp),
            'tries' => 0,
            'expires_at' => $expiresAt->timestamp,
        ], $expiresAt);

        $cooldownUntil = now()->addSeconds(self::RESEND_COOLDOWN_SECONDS);
        Cache::put($cooldownKey, $cooldownUntil->timestamp, $cooldownUntil);

        try {
            Mail::raw(
                "Your IBNCC checkout verification code is {$otp}. It expires in " . self::OTP_TTL_MINUTES . " minutes. Do not share this code with anyone.",
                function ($message) use ($normalizedEmail) {
                    $message->to($normalizedEmail)
                        ->subject('IBNCC Checkout Email Verification Code');
                }
            );
        } catch (\Throwable $e) {
            report($e);
            Cache::forget($otpKey);
            Cache::forget($cooldownKey);

            return [
                'ok' => false,
                'status' => 500,
                'message' => 'Could not send verification email. Please try again.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'A 6-digit verification code has been sent to ' . $normalizedEmail . '.',
            'cooldown' => self::RESEND_COOLDOWN_SECONDS,
            'expires_in' => self::OTP_TTL_MINUTES * 60,
        ];
    }

    /**
     * Verify a 6-digit OTP against the current session and email address.
     *
     * @return array{ok: bool, status: int, message: string, email?: string}
     */
    public function verifyOtp(string $sessionId, string $email, string $otp): array
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $otpKey = $this->otpKey($sessionId);
        $row = Cache::get($otpKey);

        if (!$row || ($row['email'] ?? '') !== $normalizedEmail) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Verification code has expired or does not match this email. Please request a new code.',
            ];
        }

        if (($row['expires_at'] ?? 0) < now()->timestamp) {
            Cache::forget($otpKey);
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Verification code has expired. Please request a new code.',
            ];
        }

        if (($row['tries'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget($otpKey);
            return [
                'ok' => false,
                'status' => 429,
                'message' => 'Too many incorrect attempts. Please request a new verification code.',
            ];
        }

        if (!Hash::check($otp, $row['hash'])) {
            $row['tries'] = ($row['tries'] ?? 0) + 1;
            $remainingTries = self::MAX_ATTEMPTS - $row['tries'];

            if ($remainingTries <= 0) {
                Cache::forget($otpKey);
                return [
                    'ok' => false,
                    'status' => 429,
                    'message' => 'Too many incorrect attempts. Please request a new verification code.',
                ];
            }

            $ttlSeconds = max(1, (int) $row['expires_at'] - now()->timestamp);
            Cache::put($otpKey, $row, now()->addSeconds($ttlSeconds));

            return [
                'ok' => false,
                'status' => 422,
                'message' => "Incorrect verification code. {$remainingTries} attempt(s) remaining.",
            ];
        }

        // Invalidate OTP immediately after successful verification
        Cache::forget($otpKey);
        Cache::forget($this->cooldownKey($sessionId));

        $verifiedExpiresAt = now()->addMinutes(self::VERIFIED_TTL_MINUTES);
        Cache::put($this->verifiedKey($sessionId), [
            'email' => $normalizedEmail,
            'verified_at' => now()->timestamp,
        ], $verifiedExpiresAt);

        session([
            'checkout_verified_email' => $normalizedEmail,
            'checkout_verified_at' => now()->timestamp,
        ]);

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Email verified successfully.',
            'email' => $normalizedEmail,
        ];
    }

    /**
     * Check whether the given email is verified for the current checkout session.
     */
    public function isEmailVerified(string $sessionId, string $email): bool
    {
        $normalizedEmail = $this->normalizeEmail($email);
        if ($normalizedEmail === '') {
            return false;
        }

        $cached = Cache::get($this->verifiedKey($sessionId));
        if (is_array($cached) && ($cached['email'] ?? null) === $normalizedEmail) {
            return true;
        }

        $sessionEmail = session('checkout_verified_email');
        $sessionVerifiedAt = (int) session('checkout_verified_at', 0);

        if ($sessionEmail === $normalizedEmail && $sessionVerifiedAt > 0) {
            return (now()->timestamp - $sessionVerifiedAt) <= (self::VERIFIED_TTL_MINUTES * 60);
        }

        return false;
    }

    /**
     * Clear verification state after order completion or when changing email.
     */
    public function clearVerification(string $sessionId): void
    {
        Cache::forget($this->verifiedKey($sessionId));
        session()->forget(['checkout_verified_email', 'checkout_verified_at']);
    }

    private function otpKey(string $sessionId): string
    {
        return "checkout_email_otp:{$sessionId}";
    }

    private function cooldownKey(string $sessionId): string
    {
        return "checkout_email_otp_cooldown:{$sessionId}";
    }

    private function verifiedKey(string $sessionId): string
    {
        return "checkout_email_verified:{$sessionId}";
    }
}

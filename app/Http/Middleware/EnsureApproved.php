<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        // Guests are handled by auth middleware or controller redirect
        if (!$user) {
            return $next($request);
        }

        $user->loadMissing('role');

        if ($user->isAdmin()) {
            return $next($request);
        }

        if ($user->isApprover()) {
            if (!$user->is_active) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $msg = 'Your staff account has been deactivated. Please contact the administration.';
                if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                    return response()->json(['message' => $msg], 403);
                }

                return redirect('/#login')->with('error', $msg);
            }

            return $next($request);
        }

        if ($user->isPendingApproval()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $msg = 'Your account is awaiting approval. Please wait until your parish verification is completed.';
            if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                return response()->json(['message' => $msg, 'approval_status' => 'pending'], 403);
            }

            return redirect()->route('register.pending')->with('error', $msg);
        }

        if ($user->isRejectedApproval()) {
            $reason = $user->rejection_reason;
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $msg = 'Your registration could not be approved. Please contact the administration for assistance.';
            if ($reason) {
                $msg .= ' Reason: ' . $reason;
            }

            if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                return response()->json([
                    'message'          => $msg,
                    'approval_status'  => 'rejected',
                    'rejection_reason' => $reason,
                ], 403);
            }

            return redirect('/#login')->with('error', $msg);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminLoginController extends Controller
{
    private function guard()
    {
        return Auth::guard('admin');
    }

    public function showLogin(Request $request)
    {
        if ($this->guard()->check() && $this->guard()->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $activeTab = old('login_type', $request->query('tab') === 'staff' ? 'staff' : 'admin');
        if (!in_array($activeTab, ['admin', 'staff'], true)) {
            $activeTab = 'admin';
        }

        return view('admin.login', compact('activeTab'));
    }

    public function login(Request $request)
    {
        $loginType = $request->input('login_type', 'admin');

        if ($loginType === 'staff') {
            return $this->loginStaff($request);
        }

        return $this->loginAdmin($request);
    }

    private function loginAdmin(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email|max:100',
            'password' => 'required|string|min:6|max:64',
        ]);

        $key = 'admin-login:' . Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($key) . ' seconds.',
            ]);
        }

        $adminRoleId = Role::where('name', 'admin')->value('id');

        if (!$this->guard()->attempt([...$credentials, 'role_id' => $adminRoleId], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Invalid email or password.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    private function loginStaff(Request $request)
    {
        $data = $request->validate([
            'staff_login' => 'required|string|max:255',
            'password'    => 'required|string|min:6|max:64',
        ], [
            'staff_login.required' => 'Email or phone number is required.',
        ]);

        $raw = trim($data['staff_login']);
        $isEmail = str_contains($raw, '@');

        if ($isEmail) {
            $identifier = Str::lower($raw);
        } else {
            $digits = preg_replace('/\D+/', '', $raw);
            $identifier = strlen($digits) > 10 ? substr($digits, -10) : $digits;
        }

        $key = 'staff-login:' . $identifier . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'staff_login' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($key) . ' seconds.',
            ]);
        }

        $user = $isEmail
            ? User::with('role')->where('email', $identifier)->first()
            : User::with('role')->where('phone', $identifier)->first();

        // Strictly allow ONLY approver role through Staff Login (blocks admins, members, guests)
        if (!$user || !$user->isApprover() || !$user->password || !Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'staff_login' => 'Invalid staff credentials.',
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'staff_login' => 'Your staff account has been deactivated. Please contact the administration.',
            ]);
        }

        RateLimiter::clear($key);

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('staff.dashboard');
    }

    public function logout(Request $request)
    {
        $this->guard()->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}

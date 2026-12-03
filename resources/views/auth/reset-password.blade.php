<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Password — {{ config('app.name', 'IBNCC') }}</title>
    <link rel="stylesheet" href="{{ asset('asset/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f4f7fb 0%, #e6eef8 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .reset-card {
            max-width: 460px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
            border: 1px solid rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .reset-head {
            background: linear-gradient(135deg, #0b2a4a, #1572e8);
            color: #fff;
            padding: 26px 28px;
            text-align: center;
        }
        .reset-head img {
            height: 46px;
            margin-bottom: 8px;
        }
        .reset-body {
            padding: 28px;
        }
        .pw-wrap {
            position: relative;
        }
        .pw-wrap .form-control {
            padding-right: 42px;
        }
        .pw-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: 0;
            color: #64748b;
            cursor: pointer;
            padding: 4px 6px;
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="reset-head">
            <img src="{{ asset('assets/images/logo_full.png') }}" alt="IBNCC">
            <h1 class="h5 fw-bold mb-1">Reset Your Password</h1>
            <p class="small mb-0 opacity-75">Enter a new secure password for your IBNCC account</p>
        </div>

        <div class="reset-body">
            @if ($errors->any())
                <div class="alert alert-danger small py-2 mb-3">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update.reset') }}" id="resetPasswordPageForm">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="rpEmail" class="form-label small fw-bold">Registered Email Address</label>
                    <input id="rpEmail" type="email" name="email" value="{{ old('email', $email) }}"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="you@example.com" required autocomplete="username">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="rpPassword" class="form-label small fw-bold">New Password</label>
                    <div class="pw-wrap">
                        <input id="rpPassword" type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Minimum 6 characters" minlength="6" maxlength="64" required autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-toggle-pw="rpPassword" aria-label="Show password">
                            <i class="fa-regular fa-eye-slash"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="rpPasswordConfirm" class="form-label small fw-bold">Confirm New Password</label>
                    <div class="pw-wrap">
                        <input id="rpPasswordConfirm" type="password" name="password_confirmation"
                               class="form-control"
                               placeholder="Re-enter new password" minlength="6" maxlength="64" required autocomplete="new-password">
                        <button type="button" class="pw-toggle" data-toggle-pw="rpPasswordConfirm" aria-label="Show password">
                            <i class="fa-regular fa-eye-slash"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2" id="rpSubmitBtn">
                    <i class="fa-solid fa-key me-1"></i> Reset Password
                </button>

                <div class="text-center mt-3">
                    <a href="{{ url('/#login') }}" class="small text-decoration-none text-muted">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Login
                    </a>
                </div>
            </form>
        </div>
    </div>

    @include('partials.notifications')
    <script>
        document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('data-toggle-pw'));
                if (!input) return;
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye-slash', !isHidden);
                    icon.classList.toggle('fa-eye', isHidden);
                }
            });
        });

        document.getElementById('resetPasswordPageForm')?.addEventListener('submit', function (e) {
            const p1 = document.getElementById('rpPassword')?.value || '';
            const p2 = document.getElementById('rpPasswordConfirm')?.value || '';
            const btn = document.getElementById('rpSubmitBtn');
            if (p1 !== p2) {
                e.preventDefault();
                if (window.IBNCCNotify) window.IBNCCNotify.toast('warning', 'Passwords do not match.');
                document.getElementById('rpPasswordConfirm')?.focus();
                return;
            }
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Resetting Password...';
            }
        });
    </script>
</body>
</html>

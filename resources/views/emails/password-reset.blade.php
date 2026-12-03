<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password — IBNCC</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f7fb;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 10px 30px rgba(15,23,42,0.06);">
                    <tr>
                        <td style="background:linear-gradient(135deg,#0b2a4a,#1572e8);padding:26px 32px;text-align:center;">
                            <img src="{{ asset('assets/images/logo_full.png') }}" alt="IBNCC" style="height:48px;width:auto;margin-bottom:8px;display:inline-block;">
                            <div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:0.3px;">
                                {{ config('app.name', 'IBNCC') }}
                            </div>
                            <div style="color:rgba(255,255,255,0.8);font-size:12px;margin-top:2px;">
                                International Business Network of Catholic Congress
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 14px;font-size:20px;font-weight:700;color:#0b2a4a;">
                                Password Reset Request
                            </h1>
                            <p style="margin:0 0 14px;font-size:14.5px;line-height:1.65;color:#334155;">
                                Hello {{ $user->name ?? 'Member' }},
                            </p>
                            <p style="margin:0 0 22px;font-size:14.5px;line-height:1.65;color:#334155;">
                                We received a request to reset the password for your {{ config('app.name', 'IBNCC') }} account. Click the button below to choose a new password:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:24px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $resetUrl }}"
                                           style="display:inline-block;background-color:#1572e8;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:13px 30px;border-radius:10px;">
                                            Reset Password
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 14px;font-size:13.5px;line-height:1.6;color:#475569;">
                                <strong>Expiration:</strong> This password reset link will expire in <strong>{{ $expireMinutes }} minutes</strong> and can only be used once.
                            </p>
                            <p style="margin:0 0 20px;font-size:13.5px;line-height:1.6;color:#475569;">
                                <strong>Security Notice:</strong> If you did not request a password reset, no further action is required — you can safely ignore this email and your password will remain unchanged.
                            </p>

                            <hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;word-break:break-all;">
                                If the button above does not work, copy and paste this link into your browser:<br>
                                <a href="{{ $resetUrl }}" style="color:#1572e8;">{{ $resetUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:16px 32px;text-align:center;font-size:12px;color:#94a3b8;border-top:1px solid #e2e8f0;">
                            &copy; {{ date('Y') }} {{ config('app.name', 'IBNCC') }}. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

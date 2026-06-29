@php
    $siteName = $appName ?? config('app.name', 'Aaranya');
    $expiresMinutes = $expires ?? (int) config('auth.passwords.users.expire', 60);
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $siteName }} password reset</title>
</head>
<body style="margin:0;padding:0;background:#f7f1ea;font-family:Arial,Helvetica,sans-serif;color:#2e241d;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f7f1ea;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#fffaf5;border:1px solid rgba(111,63,31,0.14);border-radius:20px;overflow:hidden;box-shadow:0 18px 40px rgba(24,17,13,0.12);">
                    <tr>
                        <td style="padding:28px 32px 8px 32px;">
                            <div style="font-size:12px;letter-spacing:0.24em;text-transform:uppercase;color:#a65e2f;font-weight:700;margin-bottom:10px;">{{ $siteName }}</div>
                            <h1 style="margin:0;font-size:28px;line-height:1.1;font-family:Georgia,'Times New Roman',serif;color:#1f1712;">Reset your password</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 32px 10px 32px;">
                            <p style="margin:0;font-size:15px;line-height:1.7;color:#6e625a;">
                                We received a request to reset the password for your {{ $siteName }} account. Click the button below to choose a new password.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:10px 32px 8px 32px;">
                            <a href="{{ $resetUrl }}" style="display:inline-block;background:#7d4a23;color:#fff;text-decoration:none;padding:14px 24px;border-radius:14px;font-weight:700;font-size:15px;">Reset password</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:6px 32px 8px 32px;">
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#7b6d63;">
                                This link expires in {{ $expiresMinutes }} minutes. If you did not request a reset, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:10px 32px 30px 32px;">
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#7b6d63;">
                                If the button does not work, copy and paste this URL into your browser:
                            </p>
                            <p style="margin:10px 0 0 0;font-size:13px;line-height:1.6;word-break:break-all;">
                                <a href="{{ $resetUrl }}" style="color:#7d4a23;">{{ $resetUrl }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

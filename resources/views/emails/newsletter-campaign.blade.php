<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $campaign->subject }}</title>
</head>
<body style="margin:0; padding:0; background:#f8f1ec; color:#211711; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f8f1ec; padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px; background:#fffaf6; border:1px solid #eadbd0; border-radius:24px; overflow:hidden;">
                    <tr>
                        <td style="padding:28px 30px 18px; background:linear-gradient(135deg,#3b2617,#8a4b22); color:#ffffff;">
                            @if (($company ?? null)?->logoUrl())
                                <img src="{{ $company->logoUrl() }}" alt="{{ $company->company_name }} logo" style="max-height:42px;">
                            @else
                                <div style="display:inline-block; width:42px; height:42px; line-height:42px; text-align:center; border-radius:14px; background:#b76635; font-weight:800; font-size:22px;">{{ strtoupper(substr($company->company_name ?? config('app.name', 'Aaranya'), 0, 1)) }}</div>
                            @endif
                            <div style="margin-top:14px; font-size:24px; font-weight:800; letter-spacing:0.02em;">{{ $company->company_name ?? config('app.name', 'Aaranya') }}</div>
                            <div style="margin-top:5px; color:#f4d8c8; font-size:12px; letter-spacing:0.18em; text-transform:uppercase;">{{ $company->brand_tagline ?? 'Premium Indian Fashion' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px;">
                            @if ($campaign->title)
                                <h1 style="margin:0 0 16px; color:#1f1510; font-family:Georgia, 'Times New Roman', serif; font-size:34px; line-height:1.08;">{{ $campaign->title }}</h1>
                            @endif

                            <div style="color:#51443d; font-size:16px; line-height:1.65; white-space:pre-line;">{{ $campaign->body }}</div>

                            <div style="margin-top:28px;">
                                <a href="{{ route('home') }}" style="display:inline-block; padding:13px 22px; border-radius:999px; background:#7b421f; color:#ffffff; text-decoration:none; font-weight:800;">Shop Now</a>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 30px; border-top:1px solid #eadbd0; color:#7c6a5f; font-size:12px; line-height:1.6;">
                            You are receiving this email because you subscribed to {{ $company->company_name ?? config('app.name', 'Aaranya') }} updates.
                            <br>
                            {{ $company->company_name ?? config('app.name', 'Aaranya') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

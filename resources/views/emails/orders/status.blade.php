<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;background:#f8f1ec;font-family:Arial,sans-serif;color:#211611;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#f8f1ec;padding:32px 12px;">
        <tr>
            <td align="center">
                <table width="620" cellpadding="0" cellspacing="0" role="presentation" style="max-width:620px;width:100%;background:#fff;border:1px solid #eadbd1;border-radius:24px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px;background:#3f2418;color:#fff;">
                            @if (($company ?? null)?->logoUrl())
                                <img src="{{ $company->logoUrl() }}" alt="{{ $company->company_name }} logo" style="max-height:42px;margin-bottom:12px;">
                            @endif
                            <div style="font-size:24px;font-weight:700;">{{ $company->company_name ?? config('app.name', 'Aaranya') }}</div>
                            <div style="font-size:12px;letter-spacing:4px;text-transform:uppercase;margin-top:6px;">{{ $company->brand_tagline ?? 'Premium Indian Fashion' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 32px;">
                            <p style="margin:0 0 8px;color:#a65324;font-size:12px;font-weight:700;letter-spacing:4px;text-transform:uppercase;">Order Update</p>
                            <h1 style="margin:0 0 14px;font-size:30px;line-height:1.15;color:#211611;">{{ $subjectLine }}</h1>
                            <p style="margin:0 0 22px;font-size:16px;line-height:1.6;color:#5f5048;">{{ $messageLine }}</p>
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="border:1px solid #eadbd1;border-radius:16px;padding:18px;">
                                <tr>
                                    <td style="font-size:14px;color:#6d5b50;">Order ID</td>
                                    <td align="right" style="font-size:14px;font-weight:700;">{{ $order->order_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding-top:10px;font-size:14px;color:#6d5b50;">Status</td>
                                    <td align="right" style="padding-top:10px;font-size:14px;font-weight:700;">{{ $order->statusLabel() }}</td>
                                </tr>
                                <tr>
                                    <td style="padding-top:10px;font-size:14px;color:#6d5b50;">Total</td>
                                    <td align="right" style="padding-top:10px;font-size:14px;font-weight:700;">₹{{ number_format((float) $order->total_amount, 0) }}</td>
                                </tr>
                            </table>
                            @if (($company ?? null)?->support_email)
                                <p style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#7b6a60;">If you have questions, reply to this email or contact {{ $company->support_email }}.</p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

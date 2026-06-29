<!doctype html>
<html>
<body style="font-family: Arial, sans-serif; color: #2a1a14; background: #faf7f3; padding: 24px;">
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 28px;">
        @if (($company ?? null)?->logoUrl())
            <p><img src="{{ $company->logoUrl() }}" alt="{{ $company->company_name }} logo" style="max-height:42px;"></p>
        @endif
        <p style="letter-spacing: .18em; text-transform: uppercase; color: #8a4b25; font-size: 12px; margin: 0 0 10px;">{{ $company->company_name ?? config('app.name', 'Aaranya') }} Returns</p>
        <h1 style="margin: 0 0 12px;">{{ $subjectLine }}</h1>
        <p>{{ $messageLine }}</p>
        <p><strong>Request:</strong> {{ $returnRequest->return_number }}</p>
        <p><strong>Order:</strong> {{ $returnRequest->order?->order_number }}</p>
        <p><strong>Status:</strong> {{ $returnRequest->statusLabel() }}</p>
        @if ($returnRequest->refund_amount)
            <p><strong>Refund amount:</strong> ₹{{ number_format((float) $returnRequest->refund_amount, 2) }}</p>
        @endif
        <p style="margin-top: 24px;">Thank you,<br>{{ $company->company_name ?? config('app.name', 'Aaranya') }}</p>
    </div>
</body>
</html>

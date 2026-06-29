<!doctype html>
<html>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.5;">
    @if (($company ?? null)?->logoUrl())
        <p><img src="{{ $company->logoUrl() }}" alt="{{ $company->company_name }} logo" style="max-height:42px;"></p>
    @endif
    <h1 style="font-size: 22px;">{{ $subjectLine }}</h1>
    <p>{{ $messageLine }}</p>

    <table cellpadding="6" cellspacing="0" style="border-collapse: collapse;">
        <tr>
            <td><strong>Order</strong></td>
            <td>{{ $order->order_number }}</td>
        </tr>
        <tr>
            <td><strong>Gateway</strong></td>
            <td>{{ ucfirst($payment->provider) }}</td>
        </tr>
        <tr>
            <td><strong>Amount</strong></td>
            <td>{{ strtoupper($payment->currency) }} {{ number_format((float) $payment->amount, 2) }}</td>
        </tr>
        <tr>
            <td><strong>Status</strong></td>
            <td>{{ $payment->statusLabel() }}</td>
        </tr>
        <tr>
            <td><strong>Transaction</strong></td>
            <td>{{ $payment->provider_payment_id ?: $payment->provider_order_id ?: '-' }}</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">Thank you,<br>{{ $company->company_name ?? config('app.name', 'Aaranya') }}</p>
</body>
</html>

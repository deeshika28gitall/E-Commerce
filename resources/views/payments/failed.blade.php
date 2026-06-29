@extends('layouts.app')

@section('page_title', 'Payment Status | ' . app(\App\Services\CompanyProfileService::class)->name())
@section('meta_description', 'Review your payment status and retry if needed.')

@section('content')
@php
    $order = $payment->order;
    $status = $payment->status;
    $statusLabel = $payment->statusLabel();
    $reason = match ($status) {
        'cancelled' => 'The payment was cancelled before it could be completed.',
        'expired' => 'The payment session expired before confirmation.',
        'failed' => 'The payment gateway could not confirm this payment.',
        'pending' => 'The payment is still awaiting confirmation from the gateway.',
        default => 'This payment could not be completed.',
    };
    $message = session('payment_status_message') ?: session('cart_warning') ?: session('cart_error') ?: $reason;
    $canRetry = $order
        && in_array($payment->status, ['pending', 'failed', 'cancelled', 'expired'], true)
        && in_array($payment->provider, ['stripe', 'razorpay'], true)
        && $order->payment_status !== 'paid';
@endphp
<section class="payment-failed-page container py-4 py-lg-5">
    <div class="soft-card payment-failed-card">
        <div class="payment-failed-icon" aria-hidden="true">!</div>
        <span class="section-kicker">Payment status</span>
        <h1>{{ $status === 'pending' ? 'Payment Pending' : (in_array($status, ['cancelled', 'expired'], true) ? 'Payment Not Completed' : 'Payment Failed') }}</h1>
        <p>{{ $message }}</p>

        <div class="payment-failed-grid">
            <div>
                <span>Order Number</span>
                <strong>{{ $order?->order_number ?: 'Not available' }}</strong>
            </div>
            <div>
                <span>Payment Status</span>
                <strong>{{ $statusLabel }}</strong>
            </div>
            <div>
                <span>Gateway</span>
                <strong>{{ ucfirst($payment->provider) }}</strong>
            </div>
            <div>
                <span>Amount</span>
                <strong>{{ strtoupper($payment->currency) }} {{ number_format((float) $payment->amount, 2) }}</strong>
            </div>
            <div class="payment-failed-grid-wide">
                <span>Transaction / Gateway Reference</span>
                <strong class="text-break">{{ $payment->provider_payment_id ?: $payment->provider_order_id ?: '-' }}</strong>
            </div>
        </div>

        <div class="payment-failed-actions">
            @if ($canRetry)
                <form method="POST" action="{{ route('account.payments.retry', $payment) }}">
                    @csrf
                    <button type="submit" class="btn btn-brand rounded-pill px-4">Retry Payment</button>
                </form>
            @endif
            @if ($order)
                <a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline-dark rounded-pill px-4">View Order</a>
            @endif
            <a href="{{ route('account.payments.index') }}" class="btn btn-outline-dark rounded-pill px-4">Change Payment Method</a>
            <a href="mailto:{{ app(\App\Services\CompanyProfileService::class)->supportEmail() }}?subject=Payment support for {{ $order?->order_number ?: 'order' }}" class="btn btn-outline-dark rounded-pill px-4">Contact Support</a>
        </div>
    </div>
</section>
@endsection

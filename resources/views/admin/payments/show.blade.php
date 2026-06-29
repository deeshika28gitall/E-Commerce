@extends('layouts.admin')

@section('page_title', 'Payment #' . $payment->id)
@section('heading', 'Payment details')

@section('topbar_actions')
    <a href="{{ route('admin.payments.index') }}" class="admin-link-button">Back to payments</a>
@endsection

@section('content')
@php
    $refundedTotal = (float) $payment->refunds->sum('amount');
    $remainingRefund = max(0, (float) $payment->amount - $refundedTotal);
    $canRetryStripeVerification = $payment->provider === \App\Models\PaymentGatewaySetting::PROVIDER_STRIPE
        && $payment->status !== \App\Models\Payment::STATUS_PAID
        && $payment->order?->payment_status !== \App\Models\Payment::STATUS_PAID
        && filled($payment->provider_order_id);
@endphp

<section class="admin-card mb-4">
    <div class="admin-order-detail-header">
        <div>
            <p class="admin-kicker mb-1">Payment</p>
            <h2>#{{ $payment->id }}</h2>
            <p class="admin-muted mb-0">{{ ist_datetime($payment->created_at) }}</p>
        </div>
        <div class="admin-order-status-group">
            <span class="admin-pill">{{ $payment->statusLabel() }}</span>
            <span class="admin-pill">{{ ucfirst($payment->provider) }}</span>
            @if ($canRetryStripeVerification)
                <form method="POST" action="{{ route('admin.payments.verify-stripe', $payment) }}">
                    @csrf
                    <button type="submit" class="admin-link-button">Retry verification</button>
                </form>
            @endif
        </div>
    </div>

    <div class="admin-order-info-grid">
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Order</p>
            @if ($payment->order)
                <p class="mb-1"><strong>{{ $payment->order->order_number }}</strong></p>
                <p class="admin-muted mb-0">{{ $payment->order->customer_email }}</p>
            @else
                <p class="admin-muted mb-0">No linked order.</p>
            @endif
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Amount</p>
            <p class="mb-1"><strong>{{ strtoupper($payment->currency) }} {{ number_format((float) $payment->amount, 2) }}</strong></p>
            <p class="admin-muted mb-0">Refunded: {{ strtoupper($payment->currency) }} {{ number_format($refundedTotal, 2) }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Gateway IDs</p>
            <p class="admin-muted mb-1">Order: {{ $payment->provider_order_id ?: '-' }}</p>
            <p class="admin-muted mb-0">Payment: {{ $payment->provider_payment_id ?: '-' }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Timeline</p>
            <p class="admin-muted mb-1">Paid: {{ ist_datetime($payment->paid_at) }}</p>
            <p class="admin-muted mb-0">Failed/cancelled: {{ ist_datetime($payment->failed_at) }}</p>
        </div>
    </div>
</section>

@if ($payment->order)
    <section class="admin-card mb-4">
        <div class="admin-card-header">
            <h2>Linked order</h2>
        </div>
        <a href="{{ route('admin.orders.show', $payment->order) }}" class="admin-link-button">Open order {{ $payment->order->order_number }}</a>
    </section>
@endif

<section class="admin-card admin-form-card admin-form-card--wide mb-4">
    <div class="admin-card-header">
        <h2>Manual refund</h2>
    </div>
    @if (($payment->status === 'paid' || $payment->isRefunded()) && $remainingRefund > 0)
        <form class="admin-form" method="POST" action="{{ route('admin.payments.refund', $payment) }}">
            @csrf
            <div class="admin-form-grid">
                <div>
                    <label for="refund-amount">Amount</label>
                    <input id="refund-amount" type="number" min="0.01" max="{{ $remainingRefund }}" step="0.01" name="amount" value="{{ old('amount', number_format($remainingRefund, 2, '.', '')) }}" required>
                    @error('amount') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="refund-reference">Refund reference</label>
                    <input id="refund-reference" name="refund_reference" value="{{ old('refund_reference') }}" required>
                    @error('refund_reference') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-3">
                <label for="refund-reason">Reason</label>
                <textarea id="refund-reason" name="reason" rows="3">{{ old('reason') }}</textarea>
                @error('reason') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="admin-form-actions mt-3">
                <button type="submit">Record refund</button>
            </div>
        </form>
    @else
        <p class="admin-muted mb-0">No refundable balance is available for this payment.</p>
    @endif
</section>

<section class="admin-card mb-4">
    <div class="admin-card-header">
        <h2>Refund history</h2>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Reference</th>
                    <th>Reason</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payment->refunds as $refund)
                    <tr>
                        <td>{{ ist_datetime($refund->refunded_at) }}</td>
                        <td>{{ strtoupper($refund->currency) }} {{ number_format((float) $refund->amount, 2) }}</td>
                        <td>{{ $refund->refund_reference ?: '-' }}</td>
                        <td>{{ $refund->reason ?: '-' }}</td>
                        <td>{{ $refund->creator?->display_name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No refunds recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="admin-card">
    <div class="admin-card-header">
        <h2>Webhook / gateway events</h2>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Provider</th>
                    <th>Event</th>
                    <th>Status</th>
                    <th>Message</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payment->events as $event)
                    <tr>
                        <td>{{ ist_datetime($event->created_at) }}</td>
                        <td>{{ ucfirst($event->provider) }}</td>
                        <td>{{ $event->event_type ?: $event->event_id ?: '-' }}</td>
                        <td><span class="admin-pill">{{ ucfirst($event->status) }}</span></td>
                        <td>{{ $event->message ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No gateway events logged.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

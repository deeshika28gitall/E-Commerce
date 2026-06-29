@extends('layouts.admin')

@section('page_title', $cancellation->cancellation_number)
@section('heading', $cancellation->cancellation_number)

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.cancellations.index') }}">Back to requests</a>
@endsection

@section('content')
<div class="admin-grid-two">
    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Cancellation details</h2>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <tbody>
                    <tr><th>Order</th><td><a href="{{ route('admin.orders.show', $cancellation->order) }}">{{ $cancellation->order?->order_number }}</a></td></tr>
                    <tr><th>Customer</th><td>{{ $cancellation->customer?->email ?: $cancellation->order?->customer_email }}</td></tr>
                    <tr><th>Status</th><td><span class="admin-badge">{{ $cancellation->statusLabel() }}</span></td></tr>
                    <tr><th>Reason</th><td>{{ $cancellation->displayReason() }}</td></tr>
                    <tr><th>Customer note</th><td>{{ $cancellation->customer_note ?: '-' }}</td></tr>
                    <tr><th>Approval</th><td>{{ $cancellation->requires_admin_approval ? 'Required' : 'Not required' }}</td></tr>
                    <tr><th>Requested at</th><td>{{ ist_datetime($cancellation->requested_at) }}</td></tr>
                    <tr><th>Handled by</th><td>{{ $cancellation->handler?->display_name ?: '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Admin action</h2>
        </div>
        @if (in_array($cancellation->status, [\App\Models\OrderCancellation::STATUS_REQUESTED, \App\Models\OrderCancellation::STATUS_PENDING_APPROVAL], true))
            <form class="admin-form mb-3" method="POST" action="{{ route('admin.cancellations.approve', $cancellation) }}">
                @csrf
                @method('PATCH')
                <label for="approve-note">Approval note</label>
                <textarea id="approve-note" name="admin_note" rows="3" placeholder="Optional note for this cancellation."></textarea>
                <button type="submit">Approve & Cancel Order</button>
            </form>
            <form class="admin-form" method="POST" action="{{ route('admin.cancellations.reject', $cancellation) }}">
                @csrf
                @method('PATCH')
                <label for="reject-note">Reject reason</label>
                <textarea id="reject-note" name="admin_note" rows="3" required placeholder="Explain why this request cannot be approved."></textarea>
                <button type="submit">Reject Request</button>
            </form>
        @else
            <p class="admin-muted mb-0">This cancellation request is closed.</p>
        @endif
    </section>
</div>

<section class="admin-card mt-4">
    <div class="admin-card-header">
        <h2>Order snapshot</h2>
    </div>
    <div class="admin-order-info-grid">
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Order status</p>
            <p class="mb-1"><strong>{{ $cancellation->order?->statusLabel() }}</strong></p>
            <p class="admin-muted mb-0">{{ $cancellation->order?->shippingStatusLabel() }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Payment</p>
            <p class="mb-1"><strong>{{ str_replace('_', ' ', ucfirst((string) $cancellation->order?->payment_status)) }}</strong></p>
            <p class="admin-muted mb-0">{{ $cancellation->order?->payment_provider ?: 'cod' }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Courier</p>
            <p class="mb-1"><strong>{{ $cancellation->order?->courier_name ?: '-' }}</strong></p>
            <p class="admin-muted mb-0">{{ $cancellation->order?->tracking_number ?: '-' }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Courier API payload</p>
            <p class="admin-muted mb-0">{{ data_get($cancellation->courier_payload, 'message', 'No courier cancellation payload yet.') }}</p>
        </div>
    </div>
</section>
@endsection

@extends('layouts.admin')

@section('page_title', 'Order ' . $order->order_number)
@section('heading', 'Order details')

@section('topbar_actions')
    <a href="{{ route('admin.orders.index') }}" class="admin-link-button">Back to orders</a>
@endsection

@section('content')
@php
    $statuses = \App\Models\Order::statuses();
    $shippingStatuses = \App\Models\Order::shippingStatuses();
    $latestPayment = $order->payments->first();
    $latestCancellation = $order->latestCancellation;
    $providerLabel = match ($order->payment_provider ?? 'cod') {
        'stripe' => 'Stripe',
        'razorpay' => 'Razorpay',
        default => 'Cash on Delivery',
    };
@endphp

<section class="admin-card admin-order-detail-card mb-4">
    <div class="admin-order-detail-header">
        <div>
            <p class="admin-kicker mb-1">Order</p>
            <h2>{{ $order->order_number }}</h2>
            <p class="admin-muted admin-order-date mb-0">{{ ist_datetime($order->created_at) }}</p>
        </div>
        <div class="admin-order-status-group">
            <span class="admin-pill">{{ $order->statusLabel() }}</span>
            <span class="admin-pill">{{ $order->shippingStatusLabel() }}</span>
            <span class="admin-pill">{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</span>
        </div>
    </div>

    <div class="admin-order-info-grid">
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Customer info</p>
            <p class="mb-1"><strong>{{ $order->customer_name }}</strong></p>
            <p class="admin-muted mb-1">{{ $order->customer_email }}</p>
            <p class="admin-muted mb-0">{{ $order->customer_phone }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Shipping address</p>
            @if ($order->address)
                <p class="mb-0">
                    {{ $order->address->address_line_1 }}<br>
                    @if ($order->address->address_line_2)
                        {{ $order->address->address_line_2 }}<br>
                    @endif
                    {{ $order->address->city }}, {{ $order->address->state }} {{ $order->address->postal_code }}<br>
                    {{ $order->address->country }}
                </p>
            @else
                <p class="admin-muted mb-0">No address snapshot found.</p>
            @endif
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Payment</p>
            <p class="mb-1"><strong>{{ $providerLabel }}</strong></p>
            <p class="admin-muted mb-1">Status: {{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</p>
            <p class="admin-muted mb-1">Transaction: {{ $order->transaction_id ?: '-' }}</p>
            <p class="admin-muted mb-0">Paid at: {{ ist_datetime($order->paid_at) }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Gateway IDs</p>
            <p class="admin-muted mb-1">Provider order: {{ $latestPayment?->provider_order_id ?: '-' }}</p>
            <p class="admin-muted mb-1">Provider payment: {{ $latestPayment?->provider_payment_id ?: '-' }}</p>
            <p class="admin-muted mb-0">Payment row: {{ $latestPayment ? '#' . $latestPayment->id : '-' }}</p>
        </div>
        <div class="admin-order-info-panel">
            <p class="admin-kicker mb-2">Coupon</p>
            <p class="mb-1"><strong>{{ $order->coupon_code ?: 'Not applied' }}</strong></p>
            <p class="admin-muted mb-1">Discount: ₹{{ number_format((float) $order->discount_amount, 0) }}</p>
            <p class="admin-muted mb-0">{{ $order->couponOffer?->title ?: '-' }}</p>
        </div>
    </div>
</section>

@if ($latestCancellation)
    <section class="admin-card mb-4">
        <div class="admin-card-header">
            <h2>Cancellation details</h2>
        </div>
        <div class="admin-order-info-grid">
            <div class="admin-order-info-panel">
                <p class="admin-kicker mb-2">Request</p>
                <p class="mb-1"><strong>{{ $latestCancellation->cancellation_number }}</strong></p>
                <p class="admin-muted mb-0">{{ $latestCancellation->statusLabel() }}</p>
            </div>
            <div class="admin-order-info-panel">
                <p class="admin-kicker mb-2">Reason</p>
                <p class="mb-0">{{ $latestCancellation->displayReason() }}</p>
            </div>
            <div class="admin-order-info-panel">
                <p class="admin-kicker mb-2">Customer note</p>
                <p class="admin-muted mb-0">{{ $latestCancellation->customer_note ?: '-' }}</p>
            </div>
            <div class="admin-order-info-panel">
                <p class="admin-kicker mb-2">Admin note</p>
                <p class="admin-muted mb-0">{{ $latestCancellation->admin_note ?: '-' }}</p>
            </div>
        </div>
        <div class="mt-3">
            <a href="{{ route('admin.cancellations.show', $latestCancellation) }}" class="admin-link-button">Manage cancellation</a>
        </div>
    </section>
@endif

<section class="admin-card admin-form-card admin-form-card--wide mb-4">
    <form class="admin-form" method="POST" action="{{ route('admin.orders.update', $order) }}">
        @csrf
        @method('PATCH')
        <div class="admin-form-grid">
            <div>
                <label for="order-status">Order status</label>
                <select id="order-status" name="order_status" required>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('order_status', $order->order_status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('order_status') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="payment-status">Payment status</label>
                <select id="payment-status" name="payment_status" required>
                    @foreach (['cod_pending' => 'COD Pending'] + \App\Models\Payment::statuses() as $value => $label)
                        <option value="{{ $value }}" @selected(old('payment_status', $order->payment_status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payment_status') <p class="admin-field-error">{{ $message }}</p> @enderror
                @if (($order->payment_provider ?? 'cod') !== 'cod' && ! $order->payments->contains('status', 'paid'))
                    <label class="admin-checkbox-line mt-2">
                        <input type="checkbox" name="admin_payment_override" value="1">
                        <span>I confirm this online payment was verified outside the gateway callback.</span>
                    </label>
                @endif
            </div>
            <div>
                <label for="courier-name">Courier name</label>
                <input id="courier-name" name="courier_name" value="{{ old('courier_name', $order->courier_name) }}" placeholder="Blue Dart, Delhivery, DTDC">
                @error('courier_name') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tracking-number">Tracking number</label>
                <input id="tracking-number" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" placeholder="Tracking / AWB number">
                @error('tracking_number') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="shipping-status">Shipping status</label>
                <select id="shipping-status" name="shipping_status" required onchange="this.form.requestSubmit()">
                    @foreach ($shippingStatuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('shipping_status', $order->shipping_status ?? 'pending') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('shipping_status') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tracking-url">Tracking URL</label>
                <input id="tracking-url" name="tracking_url" value="{{ old('tracking_url', $order->tracking_url) }}" placeholder="https://courier.example/track">
                @error('tracking_url') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="shipment-id">Shipment ID</label>
                <input id="shipment-id" name="shipment_id" value="{{ old('shipment_id', $order->shipment_id) }}" placeholder="Courier shipment ID">
                @error('shipment_id') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="estimated-delivery-date">Estimated delivery date</label>
                <input id="estimated-delivery-date" type="date" name="estimated_delivery_date" value="{{ old('estimated_delivery_date', $order->estimated_delivery_date?->format('Y-m-d')) }}">
                @error('estimated_delivery_date') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="actual-delivery-date">Actual delivery date</label>
                <input id="actual-delivery-date" type="date" name="actual_delivery_date" value="{{ old('actual_delivery_date', $order->actual_delivery_date?->format('Y-m-d')) }}">
                @error('actual_delivery_date') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="mt-3">
            <label for="shipping-notes">Shipping notes</label>
            <textarea id="shipping-notes" name="shipping_notes" rows="3" placeholder="Courier pickup notes, delivery exceptions, or customer-facing shipment context.">{{ old('shipping_notes', $order->shipping_notes) }}</textarea>
            @error('shipping_notes') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div class="mt-3">
            <label for="admin-notes">Admin notes</label>
            <textarea id="admin-notes" name="admin_notes" rows="4" placeholder="Internal delivery notes, courier handoff notes, or customer support context.">{{ old('admin_notes', $order->admin_notes) }}</textarea>
            @error('admin_notes') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div class="admin-form-actions mt-3">
            <button type="submit">Update tracking</button>
        </div>
    </form>
</section>

<section class="admin-card mb-4">
    <div class="admin-card-header">
        <h2>Shipping history</h2>
    </div>
    <div class="admin-shipping-history">
        @forelse ($order->shippingHistories->sortByDesc('created_at') as $history)
            <article class="admin-shipping-history-row">
                <span class="admin-badge">{{ $shippingStatuses[$history->status] ?? ucfirst(str_replace('_', ' ', $history->status)) }}</span>
                <div>
                    <strong>{{ ist_date($history->created_at) }}</strong>
                    <p class="admin-muted mb-0">{{ ist_time($history->created_at) }}{{ $history->creator ? ' by ' . $history->creator->display_name : '' }}</p>
                    @if ($history->notes)
                        <p class="mb-0 mt-1">{{ $history->notes }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="admin-muted mb-0">No shipping history recorded yet.</p>
        @endforelse
    </div>
</section>

<section class="admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Variant</th>
                    <th>SKU</th>
                    <th>Unit price</th>
                    <th>Qty</th>
                    <th class="text-end">Line total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td><strong>{{ $item->product_name_snapshot }}</strong></td>
                        <td>
                            @if ($item->color_snapshot) Color: {{ $item->color_snapshot }} @endif
                            @if ($item->size_snapshot) <span class="admin-muted">Size: {{ $item->size_snapshot }}</span> @endif
                        </td>
                        <td>{{ $item->sku_snapshot ?: '-' }}</td>
                        <td>₹{{ number_format((float) $item->unit_price, 0) }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-end"><strong>₹{{ number_format((float) $item->line_total, 0) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="admin-order-total-box">
        <div><span>Subtotal</span><strong>₹{{ number_format((float) $order->subtotal, 0) }}</strong></div>
        <div><span>Discount</span><strong>₹{{ number_format((float) $order->discount_amount, 0) }}</strong></div>
        <div><span>Coupon</span><strong>{{ $order->coupon_code ?: '-' }}</strong></div>
        <div><span>Shipping</span><strong>₹{{ number_format((float) $order->shipping_amount, 0) }}</strong></div>
        <div><span>Tax</span><strong>₹{{ number_format((float) $order->tax_amount, 0) }}</strong></div>
        <div><span>Total</span><strong>₹{{ number_format((float) $order->total_amount, 0) }}</strong></div>
    </div>
</section>
@endsection

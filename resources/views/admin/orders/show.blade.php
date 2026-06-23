@extends('layouts.admin')

@section('page_title', 'Order ' . $order->order_number)
@section('heading', 'Order details')

@section('topbar_actions')
    <a href="{{ route('admin.orders.index') }}" class="admin-link-button">Back to orders</a>
@endsection

@section('content')
@php
    $statuses = \App\Models\Order::statuses();
@endphp

<section class="admin-card admin-order-detail-card mb-4">
    <div class="admin-order-detail-header">
        <div>
            <p class="admin-kicker mb-1">Order</p>
            <h2>{{ $order->order_number }}</h2>
            <p class="admin-muted admin-order-date mb-0">{{ $order->created_at->format('d M Y, h:i A') }}</p>
        </div>
        <div class="admin-order-status-group">
            <span class="admin-pill">{{ $order->statusLabel() }}</span>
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
    </div>
</section>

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
                    @foreach (['cod_pending' => 'COD Pending', 'pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('payment_status', $order->payment_status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payment_status') <p class="admin-field-error">{{ $message }}</p> @enderror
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

@extends('layouts.app')

@section('page_title', 'Order ' . $order->order_number . ' | ' . app(\App\Services\CompanyProfileService::class)->name())
@section('meta_description', 'Your order confirmation.')

@section('content')
@php
    use App\Models\Payment;

    $paymentLabel = match ($order->payment_provider ?? 'cod') {
        'stripe' => 'Stripe',
        'razorpay' => 'Razorpay',
        default => 'Cash on Delivery',
    };
    $latestPayment = $order->latestPayment;
    $paymentStatus = $latestPayment?->status ?: $order->payment_status;
    $paymentStatusLabel = Payment::statuses()[$paymentStatus] ?? ucfirst(str_replace('_', ' ', (string) $paymentStatus));
    $transactionId = $latestPayment?->provider_payment_id ?: $order->transaction_id;
    $formatMoney = fn ($amount) => '₹' . number_format((float) $amount, 0);
    $address = $order->address;
    $showConfirmationModal = session('order_confirmation_modal') && in_array($paymentStatus, [Payment::STATUS_PAID, 'cod_pending'], true);
@endphp
<section class="order-confirmation-page container py-4 py-lg-5">
    <div class="order-confirmation-hero soft-card">
        <div class="order-confirmation-mark" aria-hidden="true">✓</div>
        <div class="order-confirmation-copy">
            <span class="section-kicker">Order placed</span>
            <h1>Order Confirmed</h1>
            <p>Your order is confirmed. We have sent the order details to your email.</p>
        </div>
        <div class="order-confirmation-number">
            <span>Order Number</span>
            <strong>{{ $order->order_number }}</strong>
        </div>
    </div>

    <div class="order-confirmation-grid">
        <article class="soft-card confirmation-panel confirmation-panel--summary">
            <div class="confirmation-panel-header">
                <div>
                    <span class="section-kicker">Payment</span>
                    <h2>Confirmation details</h2>
                </div>
                <span class="confirmation-status {{ $paymentStatus === Payment::STATUS_PAID ? 'is-paid' : 'is-pending' }}">{{ $paymentStatusLabel }}</span>
            </div>

            <div class="confirmation-facts">
                <div>
                    <span>Payment Method</span>
                    <strong>{{ $paymentLabel }}</strong>
                </div>
                <div>
                    <span>Grand Total</span>
                    <strong>{{ $formatMoney($order->total_amount) }}</strong>
                </div>
                <div>
                    <span>Transaction ID</span>
                    <strong class="text-break">{{ $transactionId ?: 'Not available yet' }}</strong>
                </div>
                <div>
                    <span>Estimated Delivery</span>
                    <strong>{{ ist_date($order->estimated_delivery_date, 'To be updated') }}</strong>
                </div>
            </div>

            <div class="confirmation-actions">
                <a href="{{ route('account.orders.show', $order) }}" class="btn btn-brand rounded-pill px-4">View Order</a>
                <a href="{{ route('account.orders.invoice', $order) }}" class="btn btn-outline-dark rounded-pill px-4">Download Invoice</a>
                <a href="{{ route('home') }}" class="btn btn-outline-dark rounded-pill px-4">Continue Shopping</a>
                <a href="{{ route('account.track-order') }}" class="btn btn-outline-dark rounded-pill px-4">Track Order</a>
            </div>
        </article>

        <aside class="soft-card confirmation-panel">
            <span class="section-kicker">Shipping Address</span>
            <h2>Delivery details</h2>
            @if ($address)
                <p class="confirmation-address">
                    <strong>{{ $address->full_name }}</strong><br>
                    {{ $address->address_line_1 }}<br>
                    @if ($address->address_line_2)
                        {{ $address->address_line_2 }}<br>
                    @endif
                    {{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}<br>
                    {{ $address->country }}<br>
                    Phone: {{ $address->phone }}
                </p>
            @else
                <p class="meta-note mb-0">No shipping address snapshot found.</p>
            @endif
        </aside>
    </div>

    <div class="order-confirmation-grid order-confirmation-grid--items">
        <section class="soft-card confirmation-panel">
            <div class="confirmation-panel-header">
                <div>
                    <span class="section-kicker">Items</span>
                    <h2>Ordered items</h2>
                </div>
                <span class="meta-note">{{ $order->items->sum('quantity') }} item(s)</span>
            </div>

            <div class="confirmation-items">
                @foreach ($order->items as $item)
                    @php
                        $image = $item->variant?->resolved_main_image_url
                            ?: $item->product?->resolved_main_image_url
                            ?: 'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=600&q=80';
                    @endphp
                    <article class="confirmation-item">
                        <img src="{{ $image }}" alt="{{ $item->product_name_snapshot }}">
                        <div>
                            <h3>{{ $item->product_name_snapshot }}</h3>
                            <p>
                                @if ($item->color_snapshot) {{ $item->color_snapshot }} @endif
                                @if ($item->size_snapshot) / {{ $item->size_snapshot }} @endif
                                @if ($item->sku_snapshot) · SKU: {{ $item->sku_snapshot }} @endif
                            </p>
                        </div>
                        <div class="confirmation-item-meta">
                            <span>Qty {{ $item->quantity }}</span>
                            <strong>{{ $formatMoney($item->line_total) }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="soft-card confirmation-panel confirmation-total-card">
            <span class="section-kicker">Summary</span>
            <h2>Order total</h2>
            <div class="cart-summary-row"><span>Subtotal</span><strong>{{ $formatMoney($order->subtotal) }}</strong></div>
            <div class="cart-summary-row"><span>Discount</span><strong>-{{ $formatMoney($order->discount_amount) }}</strong></div>
            <div class="cart-summary-row"><span>Shipping</span><strong>{{ $formatMoney($order->shipping_amount) }}</strong></div>
            <div class="cart-summary-row"><span>Tax</span><strong>{{ $formatMoney($order->tax_amount) }}</strong></div>
            <div class="cart-summary-divider my-3"></div>
            <div class="cart-summary-row order-grand-total"><span>Grand Total</span><strong>{{ $formatMoney($order->total_amount) }}</strong></div>
        </aside>
    </div>

    @if ($showConfirmationModal)
        <div class="modal fade order-confirmation-modal" id="orderConfirmationModal" tabindex="-1" aria-labelledby="orderConfirmationModalLabel" aria-hidden="true" data-order-confirmation-modal>
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="order-confirmation-modal-mark" aria-hidden="true">✓</div>
                    <span class="section-kicker">Confirmed</span>
                    <h2 id="orderConfirmationModalLabel">Your order has been confirmed.</h2>
                    <p>
                        {{ $paymentStatus === Payment::STATUS_PAID ? 'Payment successful.' : 'Your COD order has been placed.' }}
                        We have sent your order details to your email.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="{{ route('account.orders.show', $order) }}" class="btn btn-brand rounded-pill px-4">View Order</a>
                        <button type="button" class="btn btn-outline-dark rounded-pill px-4" data-bs-dismiss="modal">Continue</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection

@php
    use App\Models\Product;

    $formatMoney = fn ($amount) => '₹' . number_format((float) $amount, 0);
    $address = $order->address;
    $steps = $order->timelineSteps();
    $isCancelled = $order->order_status === \App\Models\Order::STATUS_CANCELLED;
    $latestCancellation = $order->latestCancellation;
    $activeCancellation = $latestCancellation && in_array($latestCancellation->status, [
        \App\Models\OrderCancellation::STATUS_REQUESTED,
        \App\Models\OrderCancellation::STATUS_PENDING_APPROVAL,
    ], true) ? $latestCancellation : null;
    $cancelButtonLabel = $activeCancellation
        ? 'Cancellation Requested'
        : ($order->canBeCancelled() ? ($order->requiresCancellationApproval() ? 'Request Cancellation' : 'Cancel Order') : 'Cancellation Closed');
    $paymentLabel = match ($order->payment_provider ?? 'cod') {
        'stripe' => 'Stripe',
        'razorpay' => 'Razorpay',
        default => 'Cash on Delivery',
    };
@endphp

<div class="order-detail-layout">
    <div class="order-detail-main">
        <section class="soft-card order-hero-card">
            <div class="order-hero-top">
                <div>
                    <span class="section-kicker">Order ID</span>
                    <h2>{{ $order->order_number }}</h2>
                    <p class="meta-note mb-0">Placed on {{ ist_datetime($order->created_at) }}</p>
                </div>
                <div class="order-status-pills">
                    <span class="order-status-pill {{ $isCancelled ? 'is-cancelled' : 'is-active' }}">{{ $order->statusLabel() }}</span>
                    <span class="order-status-pill">{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</span>
                </div>
            </div>

            @if ($order->courier_name || $order->tracking_number)
                <div class="order-tracking-meta">
                    <div>
                        <span>Courier</span>
                        <strong>{{ $order->courier_name ?: 'Not assigned' }}</strong>
                    </div>
                    <div>
                        <span>Tracking number</span>
                        <strong>{{ $order->tracking_number ?: 'Not available yet' }}</strong>
                    </div>
                    <div>
                        <span>Current status</span>
                        <strong>{{ $order->shippingStatusLabel() }}</strong>
                    </div>
                    <div>
                        <span>Estimated delivery</span>
                        <strong>{{ ist_date($order->estimated_delivery_date, 'Not available yet') }}</strong>
                    </div>
                </div>
                @if ($order->tracking_url)
                    <a class="btn btn-brand rounded-pill px-4 mt-3" href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer">Track Shipment</a>
                @endif
            @endif
        </section>

        <section class="soft-card order-timeline-card">
            <div class="order-section-heading">
                <span class="section-kicker">Tracking</span>
                <h3>Order timeline</h3>
            </div>
            @if ($isCancelled)
                <div class="order-cancelled-note">
                    This order was cancelled{{ $order->cancelled_at ? ' on ' . ist_datetime($order->cancelled_at) : '' }}.
                    @if ($latestCancellation)
                        <br>Reason: {{ $latestCancellation->displayReason() }}
                    @endif
                </div>
            @endif
            @if ($activeCancellation)
                <div class="order-cancelled-note">
                    Cancellation request {{ $activeCancellation->cancellation_number }} is {{ strtolower($activeCancellation->statusLabel()) }}.
                    <br>Reason: {{ $activeCancellation->displayReason() }}
                </div>
            @endif
            <div class="order-timeline">
                @foreach ($steps as $step)
                    <div class="order-timeline-step {{ $step['is_complete'] ? 'is-complete' : '' }} {{ $step['is_current'] ? 'is-current' : '' }}">
                        <span class="order-timeline-dot"></span>
                        <span>{{ $step['label'] }}</span>
                    </div>
                @endforeach
            </div>
            @if ($order->relationLoaded('shippingHistories') && $order->shippingHistories->isNotEmpty())
                <div class="order-history-list">
                    @foreach ($order->shippingHistories->sortBy('created_at') as $history)
                        <div class="order-history-row">
                            <strong>{{ \App\Models\Order::shippingStatuses()[$history->status] ?? ucfirst(str_replace('_', ' ', $history->status)) }}</strong>
                            <span>{{ ist_datetime($history->created_at) }}</span>
                            @if ($history->notes)
                                <p>{{ $history->notes }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="soft-card order-products-card">
            <div class="order-section-heading">
                <span class="section-kicker">Products</span>
                <h3>Ordered products</h3>
            </div>

            <div class="order-items-list">
                @foreach ($order->items as $item)
                    @php
                        $image = $item->variant?->resolved_main_image_url
                            ?: $item->product?->resolved_main_image_url
                            ?: 'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=600&q=80';
                    @endphp
                    <article class="order-item-row">
                        <div class="order-item-image">
                            <img src="{{ $image }}" alt="{{ $item->product_name_snapshot }}">
                        </div>
                        <div class="order-item-info">
                            <h4>{{ $item->product_name_snapshot }}</h4>
                            <p class="meta-note mb-0">
                                @if ($item->color_snapshot) Color: {{ $item->color_snapshot }} @endif
                                @if ($item->size_snapshot) · Size: {{ $item->size_snapshot }} @endif
                                @if ($item->sku_snapshot) · SKU: {{ $item->sku_snapshot }} @endif
                            </p>
                        </div>
                        <div class="order-item-stat">
                            <span>Qty</span>
                            <strong>{{ $item->quantity }}</strong>
                        </div>
                        <div class="order-item-stat">
                            <span>Unit price</span>
                            <strong>{{ $formatMoney($item->unit_price) }}</strong>
                        </div>
                        <div class="order-item-stat text-md-end">
                            <span>Line total</span>
                            <strong>{{ $formatMoney($item->line_total) }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="soft-card order-address-card">
            <div class="order-address-grid">
                <div>
                    <span class="section-kicker">Shipping Address</span>
                    @if ($address)
                        <p class="mb-0">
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
                </div>
                <div>
                    <span class="section-kicker">Billing Address</span>
                    <p class="mb-0">{{ $address ? 'Same as shipping address' : 'No billing address snapshot found.' }}</p>
                </div>
            </div>
        </section>
    </div>

    <aside class="order-detail-side">
        <section class="soft-card order-summary-card">
            <span class="section-kicker">Summary</span>
            <h3>Order summary</h3>
            <div class="cart-summary-row"><span>Subtotal</span><strong>{{ $formatMoney($order->subtotal) }}</strong></div>
            <div class="cart-summary-row"><span>Discount</span><strong>-{{ $formatMoney($order->discount_amount) }}</strong></div>
            <div class="cart-summary-row"><span>Coupon</span><strong>{{ $order->coupon_code ?: 'Not applied' }}</strong></div>
            <div class="cart-summary-row"><span>Shipping</span><strong>{{ $formatMoney($order->shipping_amount) }}</strong></div>
            <div class="cart-summary-row"><span>Tax</span><strong>{{ $formatMoney($order->tax_amount) }}</strong></div>
            <div class="cart-summary-divider my-3"></div>
            <div class="cart-summary-row order-grand-total"><span>Grand Total</span><strong>{{ $formatMoney($order->total_amount) }}</strong></div>
            <div class="cart-summary-row"><span>Payment</span><strong>{{ $paymentLabel }}</strong></div>
            <div class="cart-summary-row"><span>Payment status</span><strong>{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</strong></div>
        </section>

        <section class="soft-card order-customer-card">
            <span class="section-kicker">Customer</span>
            <h3>{{ $order->customer_name }}</h3>
            <p class="meta-note mb-1">{{ $order->customer_email }}</p>
            <p class="meta-note mb-0">{{ $order->customer_phone }}</p>
            @if ($order->notes)
                <div class="order-notes-box">
                    <span>Order Notes</span>
                    <p>{{ $order->notes }}</p>
                </div>
            @endif
        </section>

        <section class="soft-card order-actions-card">
            <a class="btn btn-brand w-100" href="{{ route('account.orders.invoice', $order) }}">Download Invoice</a>
            <form method="POST" action="{{ route('account.orders.reorder', $order) }}">
                @csrf
                <button class="btn btn-outline-dark rounded-pill w-100" type="submit">Reorder</button>
            </form>
            <button
                class="btn btn-outline-danger rounded-pill w-100"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#cancelOrderModal-{{ $order->id }}"
                {{ $order->canBeCancelled() && ! $activeCancellation ? '' : 'disabled' }}
            >
                {{ $cancelButtonLabel }}
            </button>
        </section>
    </aside>
</div>

<div class="modal fade" id="cancelOrderModal-{{ $order->id }}" tabindex="-1" aria-labelledby="cancelOrderModalLabel-{{ $order->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form method="POST" action="{{ route('account.orders.cancel', $order) }}" data-order-cancel-form>
                @csrf
                @method('PATCH')
                <div class="modal-header border-0 pb-0">
                    <div>
                        <span class="section-kicker">Cancel order</span>
                        <h2 class="modal-title h4" id="cancelOrderModalLabel-{{ $order->id }}">
                            {{ $order->requiresCancellationApproval() ? 'Request cancellation approval' : 'Confirm cancellation' }}
                        </h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="meta-note">
                        @if ($order->requiresCancellationApproval())
                            This shipment has already moved ahead, so your request will be reviewed by the admin team before cancellation.
                        @else
                            Your order will be cancelled immediately after confirmation.
                        @endif
                    </p>

                    <div class="mb-3">
                        <label class="form-label" for="cancel-reason-{{ $order->id }}">Cancellation reason</label>
                        <select class="form-select rounded-pill" id="cancel-reason-{{ $order->id }}" name="reason" required data-order-cancel-reason>
                            <option value="">Select a reason</option>
                            <option value="Ordered by mistake">Ordered by mistake</option>
                            <option value="Delivery taking too long">Delivery taking too long</option>
                            <option value="Found a better price">Found a better price</option>
                            <option value="Need to change address or size">Need to change address or size</option>
                            <option value="Changed my mind">Changed my mind</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="mb-3 d-none" data-order-cancel-other-wrap>
                        <label class="form-label" for="cancel-other-{{ $order->id }}">Tell us more</label>
                        <textarea class="form-control rounded-4" id="cancel-other-{{ $order->id }}" name="other_reason" rows="3" maxlength="1000" data-order-cancel-other></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="cancel-note-{{ $order->id }}">Additional note</label>
                        <textarea class="form-control rounded-4" id="cancel-note-{{ $order->id }}" name="customer_note" rows="2" maxlength="1000"></textarea>
                    </div>

                    <label class="d-flex gap-2 align-items-start">
                        <input class="form-check-input mt-1" type="checkbox" name="confirm_cancellation" value="1" required>
                        <span>I understand this action cannot be undone once the cancellation is completed.</span>
                    </label>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-dark rounded-pill px-4" data-bs-dismiss="modal">Keep Order</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">
                        {{ $order->requiresCancellationApproval() ? 'Send Request' : 'Confirm Cancellation' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@extends('layouts.app')

@php
    $pageTitle = 'Cart | Aaranya Fashion';
    $hasItems = $items->isNotEmpty();
    $tCart = static fn (string $key) => __('storefront.cart.' . $key);
@endphp

@section('page_title', $pageTitle)
@section('meta_description', 'View and manage your Aaranya shopping cart.')
@section('content')
<section class="container py-4 py-lg-5 cart-page">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ $tCart('shopping_cart') }}</span>
            <h1 class="section-title mb-0">{{ $tCart('your_cart') }}</h1>
            <p class="meta-note mb-0 mt-2">{{ $tCart('start_shopping') }}</p>
        </div>
        <a href="{{ route('home') }}" class="btn btn-outline-dark rounded-pill px-4">{{ $tCart('continue_shopping') }}</a>
    </div>

    @if ($hasItems)
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="d-grid gap-3">
                    @foreach ($items as $item)
                        <article class="soft-card cart-item-card p-3 p-lg-4">
                            <div class="d-flex flex-column flex-md-row gap-3 gap-lg-4">
                                <a href="{{ route('products.show', $item['slug']) }}" class="cart-item-media" aria-label="View {{ $item['name'] }}">
                                    <img
                                        src="{{ $item['main_image'] }}"
                                        alt="{{ $item['name'] }} image"
                                        onerror="this.style.display='none';this.closest('.cart-item-media').classList.add('is-broken');"
                                    >
                                    <div class="cart-item-fallback">{{ strtoupper(mb_substr(trim($item['name']), 0, 1)) }}</div>
                                </a>

                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                                        <div>
                                            <a href="{{ route('products.show', $item['slug']) }}" class="cart-item-title">{{ $item['name'] }}</a>
                                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                                <span class="pill product-stock-pill is-in-stock">{{ __('storefront.cart.in_cart') }}</span>
                                                <span class="meta-note small">{{ __('storefront.product.stock') }}: {{ $item['stock'] }}</span>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2 mt-2">
                                                @if (! empty($item['color_name']))
                                                    <span class="badge rounded-pill border text-dark bg-white">{{ __('storefront.product.color') }}: {{ $item['color_name'] }}</span>
                                                @endif
                                                @if (! empty($item['size_label']))
                                                    <span class="badge rounded-pill border text-dark bg-white">{{ __('storefront.product.size') }}: {{ $item['size_label'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <form action="{{ route('cart.destroy', $item['variant_id']) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-dark rounded-pill px-3 btn-sm">{{ $tCart('remove') }}</button>
                                        </form>
                                    </div>

                                    <div class="cart-item-meta-grid">
                                        <div class="cart-item-price">
                                            <span class="meta-label">{{ $tCart('price') }}</span>
                                            <div class="product-price-row mb-0">
                                                <span class="price">₹{{ number_format((float) ($item['sale_price'] ?? $item['price']), 0) }}</span>
                                                @if (! empty($item['sale_price']) && (float) $item['price'] > (float) $item['sale_price'])
                                                    <span class="strike">₹{{ number_format((float) $item['price'], 0) }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="cart-item-quantity">
                                            <span class="meta-label">{{ $tCart('quantity') }}</span>
                                            <form action="{{ route('cart.update', $item['variant_id']) }}" method="POST" class="cart-stepper-form">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" name="direction" value="decrease" class="cart-stepper-btn" aria-label="Decrease quantity">−</button>
                                                <span class="cart-stepper-value">{{ $item['quantity'] }}</span>
                                                <button type="submit" name="direction" value="increase" class="cart-stepper-btn" aria-label="Increase quantity" @disabled((int) $item['quantity'] >= (int) $item['stock'])>+</button>
                                            </form>
                                        </div>

                                        <div class="cart-item-total">
                                            <span class="meta-label">{{ $tCart('line_total') }}</span>
                                            <strong class="cart-line-total">₹{{ number_format((float) $item['line_total'], 0) }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-4">
                <aside class="soft-card cart-summary-card p-4 p-lg-4">
                    <span class="section-kicker">{{ $tCart('summary') }}</span>
                    <h2 class="h3 mb-3">{{ $tCart('cart_totals') }}</h2>

                    <div class="cart-summary-row">
                        <span>{{ $tCart('items') }}</span>
                        <strong>{{ $cartCount }}</strong>
                    </div>
                    <div class="cart-summary-row">
                        <span>{{ $tCart('subtotal') }}</span>
                        <strong>₹{{ number_format($subtotal, 0) }}</strong>
                    </div>
                    <form id="checkout-coupon-apply-form" action="{{ route('checkout.coupon.apply') }}" method="POST">
                        @csrf
                        <input type="hidden" name="coupon_code" id="checkout-coupon-apply-value" value="{{ old('coupon_code', $couponQuote['code'] ?? $suggestedCouponCode ?? '') }}">
                    </form>
                    <form id="checkout-coupon-remove-form" action="{{ route('checkout.coupon.remove') }}" method="POST">
                        @csrf
                        @method('DELETE')
                    </form>

                    <div class="checkout-coupon-box my-3" data-checkout-coupons>
                        <label class="form-label" for="cart-coupon-code">Coupon code</label>
                        <div class="checkout-coupon-row">
                            <input id="cart-coupon-code" class="form-control @error('coupon_code') is-invalid @enderror" value="{{ old('coupon_code', $couponQuote['code'] ?? $suggestedCouponCode ?? '') }}" placeholder="SUMMER20" data-checkout-coupon-input>
                            <button type="button" class="btn btn-outline-dark rounded-pill" data-checkout-coupon-apply>Apply</button>
                        </div>
                        @error('coupon_code') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        @if (! empty($couponQuote['code']) && ! $couponQuote['error'])
                            <div class="checkout-coupon-applied">
                                <span>{{ $couponQuote['code'] }} applied</span>
                                <button type="button" data-checkout-coupon-remove>Remove</button>
                            </div>
                        @elseif ($suggestedCouponCode)
                            <p class="meta-note small mb-0 mt-2">{{ $suggestedCouponCode }} is ready to apply.</p>
                        @endif

                        @if (! empty($couponOptions['best']))
                            @php($bestCoupon = $couponOptions['best']['coupon'])
                            <div class="checkout-best-coupon mt-3">
                                <div>
                                    <span>Available Coupon</span>
                                    <strong>{{ $bestCoupon->normalizedCode() }} — {{ $bestCoupon->discount_text }}</strong>
                                </div>
                                <button type="button" data-checkout-coupon-code="{{ $bestCoupon->normalizedCode() }}">Apply</button>
                            </div>
                        @endif

                        @if (($couponOptions['available'] ?? collect())->isNotEmpty() || ($couponOptions['near_misses'] ?? collect())->isNotEmpty())
                            <details class="checkout-coupon-list mt-3">
                                <summary>View all coupons</summary>
                                <div class="checkout-coupon-list-body">
                                    @foreach ($couponOptions['available'] as $option)
                                        @php($availableCoupon = $option['coupon'])
                                        <article class="checkout-coupon-card">
                                            <div>
                                                <strong>{{ $availableCoupon->normalizedCode() }}</strong>
                                                <span>{{ $availableCoupon->discount_text }}</span>
                                                <small>
                                                    @if ($availableCoupon->minimum_order_amount)
                                                        Min ₹{{ number_format((float) $availableCoupon->minimum_order_amount, 0) }}
                                                    @else
                                                        No minimum
                                                    @endif
                                                    @if ($availableCoupon->end_date)
                                                        · Expires {{ $availableCoupon->end_date->format('M d, Y') }}
                                                    @endif
                                                </small>
                                            </div>
                                            <button type="button" data-checkout-coupon-code="{{ $availableCoupon->normalizedCode() }}">Apply</button>
                                        </article>
                                    @endforeach

                                    @foreach ($couponOptions['near_misses'] as $nearMiss)
                                        @php($lockedCoupon = $nearMiss['coupon'])
                                        <article class="checkout-coupon-card is-locked">
                                            <div>
                                                <strong>{{ $lockedCoupon->normalizedCode() }}</strong>
                                                <span>{{ $lockedCoupon->discount_text }}</span>
                                                <small>Add ₹{{ number_format((float) $nearMiss['missing_amount'], 0) }} more to use this coupon.</small>
                                            </div>
                                            <button type="button" disabled>Apply</button>
                                        </article>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>

                    <div class="cart-summary-row">
                        <span>Discount</span>
                        <strong>-₹{{ number_format((float) ($couponQuote['discount_amount'] ?? 0), 0) }}</strong>
                    </div>
                    <div class="cart-summary-row">
                        <span>Estimated total</span>
                        <strong>₹{{ number_format((float) ($couponQuote['total'] ?? $subtotal), 0) }}</strong>
                    </div>

                    <div class="cart-summary-divider my-4"></div>

                    <a href="{{ route('checkout.show') }}" class="btn btn-brand btn-lg w-100">
                        {{ $tCart('checkout') }}
                    </a>

                    <a href="{{ route('home') }}" class="btn btn-outline-dark btn-lg w-100 mt-2">
                        {{ $tCart('continue_shopping') }}
                    </a>
                </aside>
            </div>
        </div>
    @else
        <div class="soft-card cart-empty-state p-4 p-lg-5 text-center">
            <span class="section-kicker d-block mb-2">{{ $tCart('cart_is_empty') }}</span>
            <h2 class="section-title mb-3">{{ $tCart('no_items_yet') }}</h2>
            <p class="meta-note mb-4">{{ $tCart('start_shopping') }}</p>
            <a href="{{ route('home') }}" class="btn btn-brand btn-lg rounded-pill px-4">{{ $tCart('browse_products') }}</a>
        </div>
    @endif
</section>
@endsection

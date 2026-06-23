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

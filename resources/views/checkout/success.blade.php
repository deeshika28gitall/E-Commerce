@extends('layouts.app')

@section('page_title', 'Order ' . $order->order_number . ' | Aaranya Fashion')
@section('meta_description', 'Your Aaranya order confirmation.')

@section('content')
@php
    $tOrder = static fn (string $key) => __('storefront.order.' . $key);
@endphp
<section class="container py-4 py-lg-5">
    <div class="soft-card p-4 p-lg-5 mb-4">
        <span class="section-kicker">{{ $tOrder('order_placed') }}</span>
        <h1 class="section-title mb-3">{{ $tOrder('thank_you_for_order') }}</h1>
        <p class="meta-note mb-0">{{ $tOrder('order_number') }}: <strong>{{ $order->order_number }}</strong>. {{ __('storefront.order.payment_method') }}: {{ __('storefront.order.cash_on_delivery') }}.</p>
    </div>

    @include('orders.partials.order-detail', ['order' => $order])

    <div class="d-flex flex-wrap gap-2 mt-4">
        <a href="{{ route('home') }}" class="btn btn-brand rounded-pill px-4">{{ $tOrder('continue_shopping') }}</a>
        @auth
            <a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline-dark rounded-pill px-4">{{ $tOrder('view_in_account') }}</a>
        @endauth
    </div>
</section>
@endsection

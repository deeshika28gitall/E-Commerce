@extends('layouts.account')

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', 'Track Order | Aaranya Fashion')
@section('meta_description', 'Track your Aaranya orders, courier details, delivery timeline, and shipment status.')

@section('account_title', 'Track Order')
@section('account_description', 'View courier details, delivery status, and shipment timeline for your orders.')
@section('account_actions')
    <a href="{{ route('account.orders') }}" class="btn btn-outline-dark rounded-pill px-4">My Orders</a>
@endsection

@section('account_content')
    <div class="track-order-list">
        @forelse ($orders as $order)
            <article class="soft-card track-order-card">
                <div class="track-order-header">
                    <div>
                        <span class="section-kicker">Order Number</span>
                        <h2>{{ $order->order_number }}</h2>
                        <p class="meta-note mb-0">Placed on {{ ist_datetime($order->created_at) }}</p>
                    </div>
                    <span class="order-status-pill is-active">{{ $order->shippingStatusLabel() }}</span>
                </div>

                <div class="order-tracking-meta">
                    <div><span>Courier</span><strong>{{ $order->courier_name ?: 'Not assigned' }}</strong></div>
                    <div><span>Tracking Number</span><strong>{{ $order->tracking_number ?: 'Not available yet' }}</strong></div>
                    <div><span>Estimated Delivery</span><strong>{{ ist_date($order->estimated_delivery_date, 'Not available yet') }}</strong></div>
                    <div><span>Total</span><strong>₹{{ number_format((float) $order->total_amount, 0) }}</strong></div>
                </div>

                <div class="order-timeline mt-4">
                    @foreach ($order->timelineSteps() as $step)
                        <div class="order-timeline-step {{ $step['is_complete'] ? 'is-complete' : '' }} {{ $step['is_current'] ? 'is-current' : '' }}">
                            <span class="order-timeline-dot"></span>
                            <span>{{ $step['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="track-order-footer">
                    <a class="btn btn-outline-dark rounded-pill px-4" href="{{ route('account.orders.show', $order) }}">Order Summary</a>
                    @if ($order->tracking_url)
                        <a class="btn btn-brand rounded-pill px-4" href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer">Track Shipment</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="account-card account-empty-state text-center">
                <span class="section-kicker d-block mb-2">No orders yet</span>
                <h2 class="section-title mb-3">Nothing to track yet</h2>
                <p class="meta-note mb-4">Your shipment tracking details will appear here after you place an order.</p>
                <a href="{{ route('home') }}" class="btn btn-brand rounded-pill px-4">Start shopping</a>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div class="catalog-pagination mt-4">
            {{ $orders->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

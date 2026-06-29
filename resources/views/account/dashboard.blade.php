@extends('layouts.account')

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', 'My Account | Aaranya Fashion')
@section('meta_description', 'View your Aaranya account dashboard, orders, wishlist, addresses, returns, and payments.')
@section('account_title', 'My Account')
@section('account_description', 'Your orders, saved styles, delivery addresses, and account shortcuts in one place.')

@section('account_content')
<div class="account-stats-grid">
    <article class="account-stat-card">
        <span>Total Orders</span>
        <strong>{{ $stats['total_orders'] }}</strong>
    </article>
    <article class="account-stat-card">
        <span>Pending Orders</span>
        <strong>{{ $stats['pending_orders'] }}</strong>
    </article>
    <article class="account-stat-card">
        <span>Delivered Orders</span>
        <strong>{{ $stats['delivered_orders'] }}</strong>
    </article>
    <article class="account-stat-card">
        <span>Wishlist Items</span>
        <strong>{{ $stats['wishlist_items'] }}</strong>
    </article>
    <article class="account-stat-card">
        <span>Saved Addresses</span>
        <strong>{{ $stats['saved_addresses'] }}</strong>
    </article>
</div>

<div class="row g-3 mt-1">
    <div class="col-xl-8">
        <section class="account-card">
            <div class="account-card-heading">
                <div>
                    <span class="section-kicker">Recent Orders</span>
                    <h2>Latest purchases</h2>
                </div>
                <a class="btn btn-outline-dark rounded-pill px-4" href="{{ route('account.orders') }}">View Orders</a>
            </div>

            <div class="account-recent-orders">
                @forelse ($recentOrders as $order)
                    <article class="account-recent-order">
                        <div class="account-recent-order-main">
                            <strong>{{ $order->order_number }}</strong>
                            <span>{{ ist_datetime($order->created_at) }}</span>
                        </div>
                        <div class="account-recent-order-status">
                            <span class="account-status-badge status-{{ str_replace('_', '-', $order->order_status) }}">{{ $order->statusLabel() }}</span>
                        </div>
                        <strong class="account-recent-order-amount">₹{{ number_format((float) $order->total_amount, 0) }}</strong>
                        <div class="account-recent-order-action">
                            <a class="btn btn-outline-dark btn-sm rounded-pill px-3" href="{{ route('account.orders.show', $order) }}">View</a>
                        </div>
                    </article>
                @empty
                    <div class="account-empty-state">
                        <h2>No orders yet</h2>
                        <p class="meta-note mb-3">Your first Aaranya order will appear here.</p>
                        <a href="{{ route('home') }}" class="btn btn-brand rounded-pill px-4">Start shopping</a>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="account-card">
            <span class="section-kicker">Quick Actions</span>
            <div class="account-quick-actions mt-3">
                <a href="{{ route('account.orders') }}">View Orders</a>
                <a href="{{ route('account.addresses') }}">Manage Addresses</a>
                <a href="{{ route('account.wishlist') }}">View Wishlist</a>
                <a href="{{ route('account.track-order') }}">Track Order</a>
            </div>
        </section>
    </div>
</div>
@endsection

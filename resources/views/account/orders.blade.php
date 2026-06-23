@extends('layouts.app')

@php
    $accountOrdersCms = \App\Support\PageCms::section('account', 'orders');
    $accountEmptyOrdersCms = \App\Support\PageCms::section('account', 'empty_orders');
@endphp

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', ($accountOrdersCms['meta_title'] ?? 'My Orders') . ' | Aaranya Fashion')
@section('meta_description', $accountOrdersCms['meta_description'] ?? 'View your Aaranya order history.')

@section('content')
<section class="container py-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">Account</span>
            <h1 class="section-title mb-0" data-cms-path="account.orders.title">{{ $accountOrdersCms['title'] ?? 'My Orders' }}</h1>
            <p class="meta-note mb-0 mt-2" data-cms-path="account.orders.short_description">{{ $accountOrdersCms['short_description'] ?? 'Track your Aaranya purchases and order status.' }}</p>
        </div>
        <a href="{{ route('account.profile') }}" class="btn btn-outline-dark rounded-pill px-4">Profile</a>
    </div>

    @if ($orders->isNotEmpty())
        <div class="soft-card overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order number</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Amount</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><strong>{{ $order->order_number }}</strong></td>
                                <td>{{ $order->created_at->format('d M Y') }}</td>
                                <td><span class="pill product-stock-pill is-in-stock">{{ $order->statusLabel() }}</span></td>
                                <td>₹{{ number_format((float) $order->total_amount, 0) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($orders->hasPages())
            <div class="catalog-pagination mt-4">
                {{ $orders->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @else
        <div class="soft-card p-4 p-lg-5 text-center">
            <span class="section-kicker d-block mb-2">No orders yet</span>
            <h2 class="section-title mb-3" data-cms-path="account.empty_orders.title">{{ $accountEmptyOrdersCms['title'] ?? 'No orders yet' }}</h2>
            <p class="meta-note mb-4" data-cms-path="account.empty_orders.short_description">{{ $accountEmptyOrdersCms['short_description'] ?? 'Your order history will appear here once you place an order.' }}</p>
            <a href="{{ route('home') }}" class="btn btn-brand rounded-pill px-4">Start shopping</a>
        </div>
    @endif
</section>
@endsection

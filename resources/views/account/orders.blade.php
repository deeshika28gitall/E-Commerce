@extends('layouts.account')

@php
    $accountOrdersCms = \App\Support\PageCms::section('account', 'orders');
    $accountEmptyOrdersCms = \App\Support\PageCms::section('account', 'empty_orders');
@endphp

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', ($accountOrdersCms['meta_title'] ?? 'My Orders') . ' | Aaranya Fashion')
@section('meta_description', $accountOrdersCms['meta_description'] ?? 'View your Aaranya order history.')

@section('account_title')
    <span data-cms-path="account.orders.title">{{ $accountOrdersCms['title'] ?? 'My Orders' }}</span>
@endsection
@section('account_description')
    <span data-cms-path="account.orders.short_description">{{ $accountOrdersCms['short_description'] ?? 'Track your Aaranya purchases, invoices, and delivery updates.' }}</span>
@endsection

@section('account_content')
    @if ($orders->isNotEmpty())
        <div class="account-orders-compact account-card">
            <div class="table-responsive">
                <table class="table account-orders-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order Number</th>
                            <th>Date</th>
                            <th>Payment Status</th>
                            <th>Order Status</th>
                            <th>Total Amount</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $paymentStatus = (string) ($order->payment_status ?: 'pending');
                            @endphp
                            <tr>
                                <td data-label="Order Number">
                                    <strong class="account-order-number">{{ $order->order_number }}</strong>
                                </td>
                                <td data-label="Date">{{ ist_datetime($order->created_at) }}</td>
                                <td data-label="Payment Status">
                                    <span class="account-status-badge status-{{ str_replace('_', '-', $paymentStatus) }}">{{ ucfirst(str_replace('_', ' ', $paymentStatus)) }}</span>
                                </td>
                                <td data-label="Order Status">
                                    <span class="account-status-badge status-{{ str_replace('_', '-', $order->order_status) }}">{{ $order->statusLabel() }}</span>
                                </td>
                                <td data-label="Total Amount">
                                    <strong>₹{{ number_format((float) $order->total_amount, 0) }}</strong>
                                </td>
                                <td data-label="Action" class="text-end">
                                    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-brand btn-sm rounded-pill px-3">View</a>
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
        <div class="account-card account-empty-state text-center">
            <span class="section-kicker d-block mb-2">No orders yet</span>
            <h2 class="section-title mb-3" data-cms-path="account.empty_orders.title">{{ $accountEmptyOrdersCms['title'] ?? 'No orders yet' }}</h2>
            <p class="meta-note mb-4" data-cms-path="account.empty_orders.short_description">{{ $accountEmptyOrdersCms['short_description'] ?? 'Your order history will appear here once you place an order.' }}</p>
            <a href="{{ route('home') }}" class="btn btn-brand rounded-pill px-4">Start shopping</a>
        </div>
    @endif
@endsection

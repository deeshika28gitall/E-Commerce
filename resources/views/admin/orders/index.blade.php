@extends('layouts.admin')

@section('page_title', 'Orders')
@section('heading', 'Orders')

@section('topbar_actions')
    <span class="admin-pill">{{ $orders->total() }} orders</span>
@endsection

@section('content')
@php
    $filters = [
        'all' => 'All Orders',
        'pending' => 'Pending',
        'processing' => 'Processing',
        'packed' => 'Packed',
        'shipped' => 'Shipped',
        'out_for_delivery' => 'Out for Delivery',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
@endphp

<section class="admin-card">
    <div class="admin-card-header admin-card-header--controls-only">
        <div class="admin-review-chip-row">
            @foreach ($filters as $key => $label)
                <a class="admin-review-chip {{ $status === $key ? 'is-active' : '' }}" href="{{ route('admin.orders.index', $key === 'all' ? [] : ['status' => $key]) }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order number</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><strong>{{ $order->order_number }}</strong></td>
                        <td>
                            {{ $order->customer_name }}
                            <span class="admin-muted d-block">{{ $order->customer_email }}</span>
                        </td>
                        <td>{{ $order->created_at->format('d M Y') }}</td>
                        <td>₹{{ number_format((float) $order->total_amount, 0) }}</td>
                        <td><span class="admin-pill">{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</span></td>
                        <td><span class="admin-pill">{{ $order->statusLabel() }}</span></td>
                        <td class="text-end">
                            @include('admin.partials.action-icons', [
                                'label' => 'Order actions',
                                'viewRoute' => route('admin.orders.show', $order),
                                'viewLabel' => 'View order',
                            ])
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center admin-muted py-4">No orders found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($orders->hasPages())
        <div class="admin-pagination">
            {{ $orders->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection

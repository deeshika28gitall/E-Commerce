@extends('layouts.admin')

@section('page_title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
<div class="admin-stats">
    <article class="admin-stat-card">
        <span>Total Users</span>
        <strong>{{ $totalUsers }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Total Categories</span>
        <strong>{{ $totalCategories }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Total Products</span>
        <strong>{{ $totalProducts }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Low Stock Variants</span>
        <strong>{{ $lowStockVariants }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Out of Stock Variants</span>
        <strong>{{ $outOfStockVariants }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Total Orders</span>
        <strong>{{ $totalOrders }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Total Revenue</span>
        <strong>₹{{ number_format((float) $totalRevenue, 0) }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Pending Shipments</span>
        <strong>{{ $pendingShipments }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Shipped Today</span>
        <strong>{{ $shippedToday }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Out for Delivery</span>
        <strong>{{ $outForDelivery }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Delivered Today</span>
        <strong>{{ $deliveredToday }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Avg Delivery Time</span>
        <strong>{{ $averageDeliveryTime === null ? '-' : $averageDeliveryTime . 'd' }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Total Enquiries</span>
        <strong>{{ $totalEnquiries }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>New Enquiries</span>
        <strong>{{ $newEnquiries }}</strong>
    </article>
    <article class="admin-stat-card">
        <span>Newsletter Subscribers</span>
        <strong>{{ $totalNewsletterSubscribers }}</strong>
    </article>
</div>

<section class="admin-card mb-4">
    <div class="admin-card-header">
        <h2>Latest Shipments</h2>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Courier</th>
                    <th>Tracking</th>
                    <th>Status</th>
                    <th>Estimated</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($latestShipments as $shipment)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $shipment) }}">{{ $shipment->order_number }}</a></td>
                        <td>{{ $shipment->customer_name }}</td>
                        <td>{{ $shipment->courier_name ?: '-' }}</td>
                        <td>{{ $shipment->tracking_number ?: '-' }}</td>
                        <td><span class="admin-badge">{{ $shipment->shippingStatusLabel() }}</span></td>
                        <td>{{ ist_date($shipment->estimated_delivery_date) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">No shipments yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="admin-grid-two">
    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Recent Users</h2>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentUsers as $user)
                        <tr>
                            <td>{{ $user->display_name }}</td>
                            <td>{{ $user->email }}</td>
                            <td><span class="admin-badge {{ $user->is_admin ? 'admin-badge-dark' : '' }}">{{ $user->is_admin ? 'Admin' : 'Customer' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Recent Products</h2>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentProducts as $product)
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->categories->pluck('name')->join(', ') ?: '-' }}</td>
                            <td>{{ $product->stock }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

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
        <span>Total Orders</span>
        <strong>0</strong>
    </article>
    <article class="admin-stat-card">
        <span>Total Revenue</span>
        <strong>₹0</strong>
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
                            <td>{{ $product->category->name }}</td>
                            <td>{{ $product->stock }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

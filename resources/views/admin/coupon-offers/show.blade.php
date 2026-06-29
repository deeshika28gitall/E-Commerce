@extends('layouts.admin')

@section('page_title', $offer->title)
@section('heading', $offer->title)

@section('topbar_actions')
    <a href="{{ route('admin.coupon-offers.edit', $offer) }}" class="admin-link-button">Edit offer</a>
@endsection

@section('content')
<section class="admin-card">
    <div class="admin-card-header">
        <div>
            <p class="admin-kicker mb-1">Offer details</p>
            <h2>Coupon banner</h2>
        </div>
        <div class="admin-card-actions">
            <button type="button" class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#delete-coupon-offer-{{ $offer->id }}">Delete</button>
        </div>
    </div>

    <div class="admin-product-view">
        <div class="admin-product-hero">
            @if ($offer->resolved_image_url)
                <img src="{{ $offer->resolved_image_url }}" alt="{{ $offer->title }}" class="admin-product-hero-image">
            @else
                <div class="admin-product-hero-placeholder">COUPON</div>
            @endif
        </div>

        <div class="admin-details-grid">
            <div class="admin-detail-card admin-detail-span-2">
                <span class="admin-detail-label">Title</span>
                <span class="admin-detail-value">{{ $offer->title }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Coupon code</span>
                <span class="admin-detail-value">{{ $offer->coupon_code }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Discount text</span>
                <span class="admin-detail-value">{{ $offer->discount_text }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Discount type</span>
                <span class="admin-detail-value">{{ \App\Models\CouponOffer::discountTypes()[$offer->discount_type] ?? $offer->discount_type }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Discount value</span>
                <span class="admin-detail-value">{{ number_format((float) $offer->discount_value, 2) }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Minimum order</span>
                <span class="admin-detail-value">{{ $offer->minimum_order_amount !== null ? '₹' . number_format((float) $offer->minimum_order_amount, 0) : '—' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Max discount</span>
                <span class="admin-detail-value">{{ $offer->maximum_discount_amount !== null ? '₹' . number_format((float) $offer->maximum_discount_amount, 0) : '—' }}</span>
            </div>
            <div class="admin-detail-card admin-detail-span-2">
                <span class="admin-detail-label">Subtitle</span>
                <span class="admin-detail-value">{{ $offer->subtitle ?: '—' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Button text</span>
                <span class="admin-detail-value">{{ $offer->button_text }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Button link</span>
                <a class="admin-detail-link" href="{{ $offer->button_link }}" target="_blank" rel="noopener">{{ $offer->button_link }}</a>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Active</span>
                <span class="admin-detail-value">{{ $offer->is_active ? 'Yes' : 'No' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Homepage slider</span>
                <span class="admin-detail-value">{{ $offer->show_on_homepage ? 'Yes' : 'No' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Usage</span>
                <span class="admin-detail-value">{{ $offer->used_count }}{{ $offer->total_usage_limit ? ' / ' . $offer->total_usage_limit : '' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Per-user limit</span>
                <span class="admin-detail-value">{{ $offer->per_user_usage_limit ?: '—' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">First order only</span>
                <span class="admin-detail-value">{{ $offer->first_order_only ? 'Yes' : 'No' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Free shipping</span>
                <span class="admin-detail-value">{{ $offer->isFreeShippingCoupon() ? 'Yes' : 'No' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Start date</span>
                <span class="admin-detail-value">{{ ist_date($offer->start_date, 'Always') }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">End date</span>
                <span class="admin-detail-value">{{ ist_date($offer->end_date, 'Open ended') }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Display order</span>
                <span class="admin-detail-value">{{ $offer->display_order ?? '—' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Created / updated</span>
                <span class="admin-detail-value">{{ ist_datetime($offer->created_at) }}<br>{{ ist_datetime($offer->updated_at) }}</span>
            </div>
        </div>
    </div>

    <div class="admin-table-wrap mt-3">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Used in order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><strong>{{ $order->order_number }}</strong></td>
                        <td>{{ $order->customer_email }}</td>
                        <td>₹{{ number_format((float) $order->total_amount, 0) }}</td>
                        <td>{{ ist_datetime($order->created_at) }}</td>
                        <td><a class="admin-link-button" href="{{ route('admin.orders.show', $order) }}">View</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center admin-muted py-3">No orders have used this coupon yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('admin.partials.delete-modal', [
        'modalId' => 'delete-coupon-offer-'.$offer->id,
        'title' => 'Delete coupon offer',
        'message' => 'Delete the coupon offer "'.$offer->title.'"? This action cannot be undone.',
        'action' => route('admin.coupon-offers.destroy', $offer),
        'buttonText' => 'Delete offer',
    ])
</section>
@endsection

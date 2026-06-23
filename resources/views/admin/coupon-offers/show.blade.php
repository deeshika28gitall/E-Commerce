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
                <span class="admin-detail-label">Start date</span>
                <span class="admin-detail-value">{{ optional($offer->start_date)->format('d M Y') ?? 'Always' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">End date</span>
                <span class="admin-detail-value">{{ optional($offer->end_date)->format('d M Y') ?? 'Open ended' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Display order</span>
                <span class="admin-detail-value">{{ $offer->display_order ?? '—' }}</span>
            </div>
            <div class="admin-detail-card">
                <span class="admin-detail-label">Created / updated</span>
                <span class="admin-detail-value">{{ $offer->created_at?->format('d M Y, h:i A') }}<br>{{ $offer->updated_at?->format('d M Y, h:i A') }}</span>
            </div>
        </div>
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

@extends('layouts.admin')

@section('page_title', 'View Product')
@section('heading', 'View Product')

@section('content')
<section class="admin-card">
    <div class="admin-card-header">
        <div>
            <p class="admin-kicker mb-1">Product</p>
            <h2>{{ $product->name }}</h2>
        </div>
        <div class="admin-card-actions">
            <a class="admin-link-button" href="{{ route('admin.products.index') }}">Back</a>
            @include('admin.partials.action-icons', [
                'label' => 'Product actions',
                'editRoute' => route('admin.products.edit', $product),
                'editLabel' => 'Edit product',
                'deleteRoute' => route('admin.products.destroy', $product),
                'deleteLabel' => 'Delete product',
                'deleteModalId' => 'delete-product-'.$product->id,
            ])
        </div>
    </div>

    <div class="admin-product-view">
        <div class="admin-product-hero">
            @if ($product->resolved_main_image_url)
                <img src="{{ $product->resolved_main_image_url }}" alt="{{ $product->name }}" class="admin-product-hero-image">
            @else
                <div class="admin-product-hero-placeholder">{{ strtoupper(substr($product->name, 0, 1)) }}</div>
            @endif
        </div>

        <div class="admin-details-grid">
            <article class="admin-detail-card">
                <span class="admin-detail-label">Categories</span>
                <strong class="admin-detail-value">
                    <div class="d-flex flex-wrap gap-2">
                        @forelse ($product->categories as $category)
                            <span class="admin-badge admin-badge-dark">{{ $category->name }}</span>
                        @empty
                            <span class="admin-muted">No categories</span>
                        @endforelse
                    </div>
                </strong>
            </article>
            <article class="admin-detail-card">
                <span class="admin-detail-label">Slug</span>
                <strong class="admin-detail-value">{{ $product->slug }}</strong>
            </article>
            <article class="admin-detail-card">
                <span class="admin-detail-label">Price</span>
                <strong class="admin-detail-value">₹{{ number_format((float) $product->price, 2) }}</strong>
            </article>
            <article class="admin-detail-card">
                <span class="admin-detail-label">Sale price</span>
                <strong class="admin-detail-value">{{ $product->sale_price ? '₹'.number_format((float) $product->sale_price, 2) : 'Not set' }}</strong>
            </article>
            <article class="admin-detail-card">
                <span class="admin-detail-label">Stock</span>
                <strong class="admin-detail-value">{{ $product->stock }}</strong>
            </article>
            <article class="admin-detail-card">
                <span class="admin-detail-label">Status</span>
                <strong class="admin-detail-value"><span class="admin-badge">{{ ucfirst($product->status) }}</span></strong>
            </article>
            <article class="admin-detail-card admin-detail-span-2">
                <span class="admin-detail-label">Homepage Display Sections</span>
                <strong class="admin-detail-value">
                    <div class="mb-2">
                        <span class="admin-badge">{{ $product->badge_text ?: 'No badge' }}</span>
                        <span class="admin-badge {{ ! is_null($product->homepage_sort_order) ? 'admin-badge-dark' : '' }}">
                            Sort order: {{ $product->homepage_sort_order ?? 'Not set' }}
                        </span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ([
                            'Trending' => $product->show_trending,
                            'New Arrivals' => $product->show_new_arrival,
                            'Best Sellers' => $product->show_best_seller,
                            'Offers' => $product->show_offer,
                            'Festive' => $product->show_festive,
                        ] as $label => $enabled)
                            <span class="admin-badge {{ $enabled ? 'admin-badge-dark' : '' }}">{{ $label }} {{ $enabled ? 'On' : 'Off' }}</span>
                        @endforeach
                    </div>
                </strong>
            </article>
            <article class="admin-detail-card admin-detail-span-2">
                <span class="admin-detail-label">Short description</span>
                <strong class="admin-detail-value">{{ $product->short_description }}</strong>
            </article>
            <article class="admin-detail-card admin-detail-span-2">
                <span class="admin-detail-label">Long description</span>
                <strong class="admin-detail-value">{{ $product->long_description }}</strong>
            </article>
            <article class="admin-detail-card admin-detail-span-2">
                <span class="admin-detail-label">Gallery images</span>
                @if (! empty($product->resolved_gallery_image_urls))
                    <div class="admin-gallery-list">
                        @foreach ($product->resolved_gallery_image_urls as $image)
                            <a class="admin-detail-link" href="{{ $image }}" target="_blank" rel="noreferrer">{{ $image }}</a>
                        @endforeach
                    </div>
                @else
                    <strong class="admin-detail-value">No gallery images added.</strong>
                @endif
            </article>
            <article class="admin-detail-card">
                <span class="admin-detail-label">Created</span>
                <strong class="admin-detail-value">{{ $product->created_at?->format('d M Y, h:i A') }}</strong>
            </article>
            <article class="admin-detail-card">
                <span class="admin-detail-label">Updated</span>
                <strong class="admin-detail-value">{{ $product->updated_at?->format('d M Y, h:i A') }}</strong>
            </article>
        </div>
    </div>
</section>

@include('admin.partials.delete-modal', [
    'modalId' => 'delete-product-'.$product->id,
    'title' => 'Delete product',
    'message' => 'Delete '.$product->name.'? This action cannot be undone.',
    'action' => route('admin.products.destroy', $product),
])
@endsection

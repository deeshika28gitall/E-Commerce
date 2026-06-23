@extends('layouts.admin')

@section('page_title', 'Review details')
@section('heading', 'Review details')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.reviews.index') }}">Back</a>
@endsection

@section('content')
@php
    $mediaItems = $review->display_media_items;
    $hasAssignedProduct = filled($review->product_id);
    $showProductAssignment = ! $review->is_approved || ! $hasAssignedProduct;
@endphp

<section class="admin-card admin-review-detail-page">
    <div class="admin-card-header admin-review-header">
        <div>
            <p class="admin-kicker mb-1">Review</p>
            <h2>{{ $review->name }}</h2>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="admin-badge {{ $review->is_approved ? 'admin-badge-dark' : '' }}">
                {{ $review->is_approved ? 'Approved' : 'Pending' }}
            </span>
            <span class="admin-link-button">ID #{{ $review->id }}</span>
        </div>
    </div>

    <div class="admin-review-summary-strip">
        <div class="admin-review-summary-item">
            <span class="admin-review-summary-label">Product</span>
            <strong>{{ $review->product?->name ?? 'Legacy review / unassigned' }}</strong>
        </div>
        <div class="admin-review-summary-item">
            <span class="admin-review-summary-label">Reviewer</span>
            <strong>{{ $review->name }}</strong>
        </div>
        <div class="admin-review-summary-item">
            <span class="admin-review-summary-label">Status</span>
            <strong>{{ $review->is_approved ? 'Approved' : 'Pending' }}</strong>
        </div>
        <div class="admin-review-summary-item">
            <span class="admin-review-summary-label">Rating</span>
            <strong>{{ $review->rating ? $review->rating . '/5' : '—' }}</strong>
        </div>
        <div class="admin-review-summary-item">
            <span class="admin-review-summary-label">Submitted</span>
            <strong>{{ $review->created_at->format('d M Y, h:i A') }}</strong>
        </div>
        <div class="admin-review-summary-item">
            <span class="admin-review-summary-label">Assigned product</span>
            <strong>{{ $review->product?->name ?? 'Unassigned' }}</strong>
        </div>
    </div>

    <div class="admin-review-layout">
        <div class="admin-review-main-col">
            <section class="admin-review-panel">
                <div class="admin-review-panel-header">
                    <div>
                        <p class="admin-kicker mb-1">Review content</p>
                        <h3 class="mb-0">Message and rating</h3>
                    </div>
                    <div class="admin-review-rating-pill" aria-label="{{ $review->rating ? $review->rating . ' out of 5 stars' : 'No rating' }}">
                        <span class="admin-review-rating-score">{{ $review->rating ? $review->rating . '/5' : '—' }}</span>
                        @if ($review->rating)
                            <span class="admin-review-rating-stars" aria-hidden="true">
                                @for ($i = 1; $i <= 5; $i++)
                                    <span class="{{ $i <= (int) $review->rating ? 'is-filled' : '' }}">★</span>
                                @endfor
                            </span>
                        @endif
                    </div>
                </div>

                <div class="admin-review-meta-line">
                    <span>{{ $review->product?->name ?? 'Legacy review' }}</span>
                    <span>•</span>
                    <span>{{ $review->created_at->format('d M Y, h:i A') }}</span>
                </div>

                <p class="admin-review-message">{{ $review->review_message }}</p>
            </section>

            <section class="admin-review-panel">
                <div class="admin-review-panel-header">
                    <div>
                        <p class="admin-kicker mb-1">Review media</p>
                        <h3 class="mb-0">Thumbnails only</h3>
                    </div>
                    <span class="admin-link-button">{{ $mediaItems->count() }} media</span>
                </div>

                @if ($mediaItems->isNotEmpty())
                    <div class="admin-review-thumbs">
                        @foreach ($mediaItems as $media)
                            @php
                                $isVideo = ($media['type'] ?? 'image') === 'video';
                            @endphp
                            <article class="admin-review-thumb-card">
                                <button
                                    type="button"
                                    class="admin-review-thumb-trigger"
                                    data-review-media-trigger
                                    data-media-type="{{ $isVideo ? 'video' : 'image' }}"
                                    data-media-src="{{ $media['url'] }}"
                                    data-media-label="{{ $media['name'] ?: 'Review media' }}"
                                >
                                    @if ($isVideo)
                                        <video preload="metadata" muted playsinline>
                                            <source src="{{ $media['url'] }}">
                                        </video>
                                        <span class="admin-review-thumb-badge">Video</span>
                                    @else
                                        <img src="{{ $media['url'] }}" alt="{{ $review->name }} review media {{ $loop->iteration }}" loading="lazy">
                                        <span class="admin-review-thumb-badge">Image</span>
                                    @endif
                                </button>
                                <div class="admin-review-thumb-actions">
                                    <a href="{{ $media['url'] }}" target="_blank" rel="noreferrer" class="admin-link-button">Open</a>
                                    <a href="{{ $media['url'] }}" download class="admin-link-button">Download</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="admin-review-empty">No media uploaded for this review.</p>
                @endif
            </section>
        </div>

        <aside class="admin-review-side-col">
            <section class="admin-review-panel">
                <div class="admin-review-panel-header">
                    <div>
                        <p class="admin-kicker mb-1">Reviewer</p>
                        <h3 class="mb-0">Contact info</h3>
                    </div>
                </div>

                <div class="admin-review-info-list">
                    <div>
                        <span class="admin-review-summary-label">Name</span>
                        <strong>{{ $review->name }}</strong>
                    </div>
                    <div>
                        <span class="admin-review-summary-label">Email</span>
                        <strong class="text-break">{{ $review->email ?: '—' }}</strong>
                    </div>
                    <div>
                        <span class="admin-review-summary-label">Phone</span>
                        <strong>{{ $review->phone ?: '—' }}</strong>
                    </div>
                    <div>
                        <span class="admin-review-summary-label">City</span>
                        <strong>{{ $review->city ?: '—' }}</strong>
                    </div>
                </div>
            </section>

            @if ($showProductAssignment)
                <section id="review-product-assignment" class="admin-review-panel admin-review-panel-soft">
                    <div class="admin-review-panel-header">
                        <div>
                            <p class="admin-kicker mb-1">Product assignment</p>
                            <h3 class="mb-0">Assign or change product</h3>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.reviews.product.update', $review) }}" class="admin-form admin-review-assign-form">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="review-product-id">Product</label>
                            <select id="review-product-id" name="product_id">
                                <option value="">Unassigned / legacy</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" @selected((string) old('product_id', $review->product_id) === (string) $product->id)>{{ $product->name }}</option>
                                @endforeach
                            </select>
                            <p class="admin-field-help">Use this to link legacy reviews to a product or change the assigned product later.</p>
                        </div>

                        <div class="admin-form-actions">
                            <button type="submit" class="btn btn-brand">Save product</button>
                        </div>
                    </form>
                </section>
            @else
                <div class="d-flex align-items-center justify-content-start">
                    <button
                        type="button"
                        class="admin-link-button"
                        data-bs-toggle="collapse"
                        data-bs-target="#review-product-assignment-collapse"
                        aria-expanded="false"
                        aria-controls="review-product-assignment-collapse"
                    >
                        Change assigned product
                    </button>
                </div>

                <section class="collapse mt-3 admin-review-panel admin-review-panel-soft" id="review-product-assignment-collapse">
                    <div class="admin-review-panel-header">
                        <div>
                            <p class="admin-kicker mb-1">Product assignment</p>
                            <h3 class="mb-0">Assign or change product</h3>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.reviews.product.update', $review) }}" class="admin-form admin-review-assign-form">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="review-product-id-collapsed">Product</label>
                            <select id="review-product-id-collapsed" name="product_id">
                                <option value="">Unassigned / legacy</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" @selected((string) old('product_id', $review->product_id) === (string) $product->id)>{{ $product->name }}</option>
                                @endforeach
                            </select>
                            <p class="admin-field-help">Use this to link legacy reviews to a product or change the assigned product later.</p>
                        </div>

                        <div class="admin-form-actions">
                            <button type="submit" class="btn btn-brand">Save product</button>
                        </div>
                    </form>
                </section>
            @endif

            <section class="admin-review-panel">
                <div class="admin-review-panel-header">
                    <div>
                        <p class="admin-kicker mb-1">Moderation</p>
                        <h3 class="mb-0">Actions</h3>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <form method="POST" action="{{ $review->is_approved ? route('admin.reviews.unapprove', $review) : route('admin.reviews.approve', $review) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-brand w-100">
                            {{ $review->is_approved ? 'Mark pending' : 'Approve review' }}
                        </button>
                    </form>

                    <button type="button" class="btn btn-outline-dark w-100" data-bs-toggle="modal" data-bs-target="#delete-review-{{ $review->id }}">
                        Delete review
                    </button>
                </div>
            </section>
        </aside>
    </div>
</section>

<div class="modal fade" id="reviewMediaModal" tabindex="-1" aria-hidden="true" data-review-media-modal>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" data-review-media-modal-title>Review media</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <img src="" alt="Review media preview" class="w-100 rounded-4" data-review-media-modal-image hidden>
                <video controls playsinline class="w-100 rounded-4" data-review-media-modal-video hidden></video>
            </div>
        </div>
    </div>
</div>

@include('admin.partials.delete-modal', [
    'modalId' => 'delete-review-'.$review->id,
    'title' => 'Delete review',
    'message' => 'Delete the review from '.$review->name.'? This action cannot be undone.',
    'action' => route('admin.reviews.destroy', $review),
])
@endsection

@extends('layouts.admin')

@section('page_title', 'Reviews')
@section('heading', 'Reviews')

@section('topbar_actions')
    <span class="admin-link-button">{{ $reviews->total() }} reviews</span>
@endsection

@section('content')
@php
    $quickFilter = $filters['filter'] ?? 'all';
    $baseQuery = request()->except(['page', 'category_id', 'date']);
    $chipDefinitions = [
        ['label' => 'All Reviews', 'filter' => 'all'],
        ['label' => 'Pending', 'filter' => 'pending'],
        ['label' => 'Approved', 'filter' => 'approved'],
        ['label' => 'With Media', 'filter' => 'media'],
        ['label' => '5 Star', 'filter' => 'five_star'],
        ['label' => '4 Star', 'filter' => 'four_star'],
        ['label' => 'Recent', 'filter' => 'recent'],
    ];
    $filterUrl = static function (string $filter) use ($baseQuery): string {
        return route('admin.reviews.index', array_merge(
            \Illuminate\Support\Arr::except($baseQuery, ['filter']),
            ['filter' => $filter]
        ));
    };
@endphp

<section class="admin-card admin-review-index-card">
    <div class="admin-card-header admin-review-index-header admin-card-header--controls-only">
        <div class="admin-review-toolbar">
            <div class="admin-review-chip-row" aria-label="Review filters">
                @foreach ($chipDefinitions as $chip)
                    <a
                        href="{{ $filterUrl($chip['filter']) }}"
                        class="admin-review-chip {{ $quickFilter === $chip['filter'] ? 'is-active' : '' }}"
                        @if ($quickFilter === $chip['filter']) aria-current="true" @endif
                    >
                        {{ $chip['label'] }}
                    </a>
                @endforeach
            </div>

            <form class="admin-review-product-filter" method="GET" action="{{ route('admin.reviews.index') }}">
                <input type="hidden" name="filter" value="{{ $quickFilter }}">
                <label class="admin-review-product-filter-label" for="admin-review-product-filter">Product</label>
                <select
                    id="admin-review-product-filter"
                    name="product_id"
                    class="admin-review-product-select"
                    onchange="if (!this.value) { this.removeAttribute('name'); } else { this.name = 'product_id'; } this.form.submit();"
                >
                    <option value="">All Products</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected((string) ($filters['product_id'] ?? '') === (string) $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <p class="admin-review-toolbar-note mb-0">
        Newest reviews appear first. The <strong>Recent</strong> chip shows the last 7 days.
    </p>

    <div class="admin-table-wrap admin-table-wrap--reviews mt-3">
        <table class="admin-table admin-table--reviews">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Customer Name</th>
                    <th>Rating</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    @php
                        $deleteModalId = 'delete-review-'.$review->id;
                    @endphp
                    <tr>
                        <td>
                            <strong class="d-block text-truncate admin-review-product-name">{{ $review->product?->name ?? 'Legacy review' }}</strong>
                        </td>
                        <td>{{ $review->name }}</td>
                        <td>{{ $review->rating ? $review->rating . '/5' : '—' }}</td>
                        <td>
                            <span class="admin-badge {{ $review->is_approved ? 'admin-badge-dark' : '' }}">
                                {{ $review->is_approved ? 'Approved' : 'Pending' }}
                            </span>
                        </td>
                        <td>{{ $review->created_at->format('d M Y') }}</td>
                        <td>
                            <div class="admin-action-icons admin-actions-cell">
                                <a
                                    href="{{ route('admin.reviews.show', $review) }}"
                                    class="admin-action-btn admin-action-btn-view"
                                    aria-label="View review"
                                    title="View review"
                                >
                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M12 5c5.5 0 10 4.5 10 7s-4.5 7-10 7S2 14.5 2 12s4.5-7 10-7Zm0 2C7.8 7 4.2 10.1 4 12c.2 1.9 3.8 5 8 5s7.8-3.1 8-5c-.2-1.9-3.8-5-8-5Zm0 1.5A3.5 3.5 0 1 1 8.5 12 3.5 3.5 0 0 1 12 8.5Zm0 2A1.5 1.5 0 1 0 13.5 12 1.5 1.5 0 0 0 12 10.5Z" fill="currentColor"/>
                                    </svg>
                                </a>

                                <form method="POST" action="{{ $review->is_approved ? route('admin.reviews.unapprove', $review) : route('admin.reviews.approve', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="admin-action-btn {{ $review->is_approved ? 'admin-action-btn-edit' : 'admin-action-btn-view' }}"
                                        aria-label="{{ $review->is_approved ? 'Mark review as pending' : 'Approve review' }}"
                                        title="{{ $review->is_approved ? 'Mark pending' : 'Approve review' }}"
                                    >
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            @if ($review->is_approved)
                                                <path d="M6 4h12v2h-2.2l-1.2 14H9.4L8.2 6H6V4Zm3.1 2 1 12h3.8l1-12H9.1Zm1.9 3h2v7h-2V9Z" fill="currentColor"/>
                                            @else
                                                <path d="M12 4 2 9l10 5 8-4v5h2V9L12 4Zm0 9 6-3v4l-6 3-6-3V10l6 3Z" fill="currentColor"/>
                                            @endif
                                        </svg>
                                    </button>
                                </form>

                                <button
                                    type="button"
                                    class="admin-action-btn admin-action-btn-delete"
                                    data-bs-toggle="modal"
                                    data-bs-target="#{{ $deleteModalId }}"
                                    aria-label="Delete review"
                                    title="Delete review"
                                >
                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M9 3h6l1 2h5v2H3V5h5l1-2Zm1 6h2v9h-2V9Zm4 0h2v9h-2V9ZM6 7h12l-1 13a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L6 7Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>

                    @include('admin.partials.delete-modal', [
                        'modalId' => $deleteModalId,
                        'title' => 'Delete review',
                        'message' => 'Delete the review from '.$review->name.'? This action cannot be undone.',
                        'action' => route('admin.reviews.destroy', $review),
                        'buttonText' => 'Delete review',
                    ])
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <strong class="d-block mb-1">No reviews yet</strong>
                            <span class="text-secondary">Approved and pending reviews will appear here.</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($reviews->hasPages())
        <div class="d-flex justify-content-end mt-3">
            {{ $reviews->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection

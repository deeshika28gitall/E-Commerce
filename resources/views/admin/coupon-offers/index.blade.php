@extends('layouts.admin')

@section('page_title', 'Offers / Coupons')
@section('heading', 'Offers / Coupons')

@section('content')
<section class="admin-card admin-coupon-index-card">
    <div class="admin-card-header admin-coupon-toolbar">
        <form class="admin-form admin-coupon-filter-form" method="GET" action="{{ route('admin.coupon-offers.index') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search code or title">
            <select name="status">
                <option value="">All statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
            <button type="submit" class="admin-coupon-filter-button">Filter</button>
            <a class="admin-link-button admin-coupon-reset-button" href="{{ route('admin.coupon-offers.index') }}">Reset</a>
        </form>
        <div class="admin-coupon-toolbar-actions">
            <span class="admin-coupon-count">{{ $offers->total() }} offers</span>
            <a href="{{ route('admin.coupon-offers.create') }}" class="admin-action-button admin-coupon-new-button">New offer</a>
        </div>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table admin-table--coupon-offers">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Coupon code</th>
                    <th>Active</th>
                    <th>Type</th>
                    <th>Used</th>
                    <th>Homepage</th>
                    <th>Start / End</th>
                    <th>Display order</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($offers as $offer)
                    @php($deleteModalId = 'delete-coupon-offer-'.$offer->id)
                    <tr>
                        <td>
                            <strong class="admin-coupon-title">{{ $offer->title }}</strong>
                            @if ($offer->subtitle)
                                <span class="admin-coupon-subtitle">{{ $offer->subtitle }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="admin-coupon-code">{{ $offer->coupon_code }}</span>
                        </td>
                        <td>
                            <span class="admin-badge {{ $offer->is_active ? 'admin-badge-dark' : '' }}">
                                {{ $offer->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>{{ \App\Models\CouponOffer::discountTypes()[$offer->discount_type] ?? ucfirst((string) $offer->discount_type) }}</td>
                        <td>{{ $offer->used_count }}{{ $offer->total_usage_limit ? ' / ' . $offer->total_usage_limit : '' }}</td>
                        <td>
                            <span class="admin-badge {{ $offer->show_on_homepage ? 'admin-badge-dark' : '' }}">
                                {{ $offer->show_on_homepage ? 'Yes' : 'No' }}
                            </span>
                        </td>
                        <td>
                            <span class="d-block">{{ ist_date($offer->start_date, 'Always') }}</span>
                            <span class="text-secondary d-block">{{ ist_date($offer->end_date, 'Open ended') }}</span>
                        </td>
                        <td>{{ $offer->display_order ?? '—' }}</td>
                        <td>
                            <div class="admin-action-icons admin-actions-cell">
                                <a href="{{ route('admin.coupon-offers.show', $offer) }}" class="admin-action-btn admin-action-btn-view" aria-label="View offer" title="View offer">
                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M12 5c5.5 0 10 4.5 10 7s-4.5 7-10 7S2 14.5 2 12s4.5-7 10-7Zm0 2C7.8 7 4.2 10.1 4 12c.2 1.9 3.8 5 8 5s7.8-3.1 8-5c-.2-1.9-3.8-5-8-5Zm0 1.5A3.5 3.5 0 1 1 8.5 12 3.5 3.5 0 0 1 12 8.5Zm0 2A1.5 1.5 0 1 0 13.5 12 1.5 1.5 0 0 0 12 10.5Z" fill="currentColor"/>
                                    </svg>
                                </a>
                                <a href="{{ route('admin.coupon-offers.edit', $offer) }}" class="admin-action-btn admin-action-btn-edit" aria-label="Edit offer" title="Edit offer">
                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M4 17.25V20h2.75L18.81 7.94l-2.75-2.75L4 17.25Zm14.71-9.21a1 1 0 0 0 0-1.41l-1.34-1.34a1 1 0 0 0-1.41 0l-1.05 1.05 2.75 2.75 1.05-1.05Z" fill="currentColor"/>
                                    </svg>
                                </a>
                                <button type="button" class="admin-action-btn admin-action-btn-delete" data-bs-toggle="modal" data-bs-target="#{{ $deleteModalId }}" aria-label="Delete offer" title="Delete offer">
                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M9 3h6l1 2h5v2H3V5h5l1-2Zm1 6h2v9h-2V9Zm4 0h2v9h-2V9ZM6 7h12l-1 13a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L6 7Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>

                    @include('admin.partials.delete-modal', [
                        'modalId' => $deleteModalId,
                        'title' => 'Delete coupon offer',
                        'message' => 'Delete the coupon offer "'.$offer->title.'"? This action cannot be undone.',
                        'action' => route('admin.coupon-offers.destroy', $offer),
                        'buttonText' => 'Delete offer',
                    ])
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <strong class="d-block mb-1">No coupon offers yet</strong>
                            <span class="text-secondary">Create a coupon offer to show a banner above the homepage hero.</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($offers->hasPages())
        <div class="admin-pagination d-flex justify-content-end">
            {{ $offers->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection

@extends('layouts.admin')

@section('page_title', 'Cancellation Requests')
@section('heading', 'Cancellation Requests')

@section('content')
@php
    $cancellationSummary = [
        'total' => \App\Models\OrderCancellation::query()->count(),
        'pending' => \App\Models\OrderCancellation::query()
            ->whereIn('status', [
                \App\Models\OrderCancellation::STATUS_REQUESTED,
                \App\Models\OrderCancellation::STATUS_PENDING_APPROVAL,
            ])
            ->count(),
        'approved' => \App\Models\OrderCancellation::query()
            ->where('status', \App\Models\OrderCancellation::STATUS_APPROVED)
            ->count(),
        'completed' => \App\Models\OrderCancellation::query()
            ->where('status', \App\Models\OrderCancellation::STATUS_COMPLETED)
            ->count(),
    ];

    $statusTone = static fn (string $status): string => match ($status) {
        \App\Models\OrderCancellation::STATUS_APPROVED,
        \App\Models\OrderCancellation::STATUS_COMPLETED => 'is-positive',
        \App\Models\OrderCancellation::STATUS_REJECTED => 'is-danger',
        \App\Models\OrderCancellation::STATUS_REQUESTED,
        \App\Models\OrderCancellation::STATUS_PENDING_APPROVAL => 'is-pending',
        default => 'is-neutral',
    };
@endphp

<section class="admin-cancellation-summary" aria-label="Cancellation request summary">
    <article class="admin-cancellation-summary-card">
        <span>Total Requests</span>
        <strong>{{ number_format($cancellationSummary['total']) }}</strong>
    </article>
    <article class="admin-cancellation-summary-card">
        <span>Pending Review</span>
        <strong>{{ number_format($cancellationSummary['pending']) }}</strong>
    </article>
    <article class="admin-cancellation-summary-card">
        <span>Approved</span>
        <strong>{{ number_format($cancellationSummary['approved']) }}</strong>
    </article>
    <article class="admin-cancellation-summary-card">
        <span>Completed</span>
        <strong>{{ number_format($cancellationSummary['completed']) }}</strong>
    </article>
</section>

<section class="admin-card admin-cancellation-filter-card">
    <div class="admin-card-header admin-cancellation-card-header">
        <h2>Filter requests</h2>
    </div>
    <form class="admin-form admin-cancellation-filter-form" method="GET" action="{{ route('admin.cancellations.index') }}">
        <div class="admin-cancellation-filter-grid">
            <div class="admin-cancellation-filter-field">
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cancellation, order, customer">
            </div>
            <div class="admin-cancellation-filter-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="all" @selected($status === 'all')>All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin-cancellation-filter-actions">
                <button type="submit" class="admin-cancellation-filter-button">Filter</button>
                <a class="admin-link-button admin-cancellation-filter-button admin-cancellation-filter-reset" href="{{ route('admin.cancellations.index') }}">Reset</a>
            </div>
        </div>
    </form>
</section>

<section class="admin-card admin-cancellation-requests-card">
    <div class="admin-card-header admin-cancellation-card-header">
        <h2>Requests</h2>
        <span class="admin-cancellation-count">{{ number_format($cancellations->total()) }} found</span>
    </div>
    @if ($cancellations->count() > 0)
        <div class="admin-table-wrap admin-cancellation-table-wrap">
            <table class="admin-table admin-cancellation-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Approval</th>
                        <th>Requested</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cancellations as $cancellation)
                        <tr>
                            <td><strong class="admin-cancellation-number">{{ $cancellation->cancellation_number }}</strong></td>
                            <td>{{ $cancellation->order?->order_number }}</td>
                            <td class="admin-cancellation-customer">{{ $cancellation->customer?->email ?: $cancellation->order?->customer_email }}</td>
                            <td><span class="admin-cancellation-reason">{{ $cancellation->displayReason() }}</span></td>
                            <td><span class="admin-cancellation-status-badge {{ $statusTone((string) $cancellation->status) }}">{{ $cancellation->statusLabel() }}</span></td>
                            <td>{{ $cancellation->requires_admin_approval ? 'Admin review' : 'Instant' }}</td>
                            <td>{{ ist_datetime($cancellation->requested_at) }}</td>
                            <td><a class="admin-cancellation-manage-link" href="{{ route('admin.cancellations.show', $cancellation) }}">Manage</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="admin-cancellation-empty">
            <strong>No cancellation requests found</strong>
            <span>Try adjusting the search or status filter.</span>
        </div>
    @endif

    @if ($cancellations->hasPages())
        <div class="admin-pagination">{{ $cancellations->links('pagination::bootstrap-5') }}</div>
    @endif
</section>
@endsection

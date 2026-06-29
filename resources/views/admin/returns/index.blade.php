@extends('layouts.admin')

@section('page_title', 'Returns / Exchanges')
@section('heading', 'Returns / Exchanges')

@section('content')
@php
    $returnSummary = [
        'total' => \App\Models\ReturnRequest::query()->count(),
        'pending' => \App\Models\ReturnRequest::query()
            ->whereIn('status', [\App\Models\ReturnRequest::STATUS_REQUESTED, \App\Models\ReturnRequest::STATUS_UNDER_REVIEW])
            ->count(),
        'approved' => \App\Models\ReturnRequest::query()
            ->where('status', \App\Models\ReturnRequest::STATUS_APPROVED)
            ->count(),
        'completed' => \App\Models\ReturnRequest::query()
            ->where('status', \App\Models\ReturnRequest::STATUS_COMPLETED)
            ->count(),
    ];

    $statusTone = static fn (string $status): string => match ($status) {
        \App\Models\ReturnRequest::STATUS_APPROVED,
        \App\Models\ReturnRequest::STATUS_COMPLETED,
        \App\Models\ReturnRequest::STATUS_REFUNDED => 'is-positive',
        \App\Models\ReturnRequest::STATUS_REJECTED,
        \App\Models\ReturnRequest::STATUS_CANCELLED => 'is-danger',
        \App\Models\ReturnRequest::STATUS_REQUESTED,
        \App\Models\ReturnRequest::STATUS_UNDER_REVIEW => 'is-pending',
        default => 'is-neutral',
    };
@endphp

<section class="admin-return-summary" aria-label="Return request summary">
    <article class="admin-return-summary-card">
        <span>Total Requests</span>
        <strong>{{ number_format($returnSummary['total']) }}</strong>
    </article>
    <article class="admin-return-summary-card">
        <span>Pending Review</span>
        <strong>{{ number_format($returnSummary['pending']) }}</strong>
    </article>
    <article class="admin-return-summary-card">
        <span>Approved</span>
        <strong>{{ number_format($returnSummary['approved']) }}</strong>
    </article>
    <article class="admin-return-summary-card">
        <span>Completed</span>
        <strong>{{ number_format($returnSummary['completed']) }}</strong>
    </article>
</section>

<section class="admin-card admin-return-filter-card">
    <div class="admin-card-header admin-return-card-header">
        <h2>Filter requests</h2>
    </div>
    <form class="admin-form admin-return-filter-form" method="GET" action="{{ route('admin.returns.index') }}">
        <div class="admin-return-filter-grid">
            <div class="admin-return-filter-field admin-return-filter-search">
                <label for="search">Search</label>
                <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Return, order, customer">
            </div>
            <div class="admin-return-filter-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="all" @selected($status === 'all')>All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin-return-filter-field">
                <label for="type">Type</label>
                <select id="type" name="type">
                    <option value="all" @selected($type === 'all')>All types</option>
                    <option value="return" @selected($type === 'return')>Return</option>
                    <option value="exchange" @selected($type === 'exchange')>Exchange</option>
                </select>
            </div>
            <div class="admin-return-filter-actions">
                <button type="submit" class="admin-return-filter-button">Filter</button>
                <a class="admin-link-button admin-return-filter-button admin-return-filter-reset" href="{{ route('admin.returns.index') }}">Reset</a>
            </div>
        </div>
    </form>
</section>

<section class="admin-card admin-return-requests-card">
    <div class="admin-card-header admin-return-card-header">
        <h2>Requests</h2>
        <span class="admin-return-count">{{ number_format($returns->total()) }} found</span>
    </div>
    @if ($returns->count() > 0)
        <div class="admin-table-wrap admin-return-table-wrap">
            <table class="admin-table admin-return-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th class="admin-return-money">Refund</th>
                        <th>Requested</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($returns as $returnRequest)
                        <tr>
                            <td><strong class="admin-return-number">{{ $returnRequest->return_number }}</strong></td>
                            <td>{{ $returnRequest->order?->order_number }}</td>
                            <td class="admin-return-customer">{{ $returnRequest->customer?->email ?: $returnRequest->order?->customer_email }}</td>
                            <td>
                                <span class="admin-return-type-badge {{ $returnRequest->request_type === \App\Models\ReturnRequest::TYPE_EXCHANGE ? 'is-exchange' : 'is-return' }}">
                                    {{ ucfirst($returnRequest->request_type) }}
                                </span>
                            </td>
                            <td><span class="admin-return-status-badge {{ $statusTone((string) $returnRequest->status) }}">{{ $returnRequest->statusLabel() }}</span></td>
                            <td class="admin-return-money">{{ $returnRequest->refund_amount ? '₹' . number_format((float) $returnRequest->refund_amount, 0) : '-' }}</td>
                            <td>{{ ist_datetime($returnRequest->requested_at) }}</td>
                            <td><a class="admin-return-manage-link" href="{{ route('admin.returns.show', $returnRequest) }}">Manage</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="admin-return-empty">
            <strong>No return or exchange requests found</strong>
            <span>Try adjusting the search, status, or type filters.</span>
        </div>
    @endif

    @if ($returns->hasPages())
        <div class="admin-pagination">{{ $returns->links('pagination::bootstrap-5') }}</div>
    @endif
</section>
@endsection

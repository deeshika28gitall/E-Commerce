@extends('layouts.admin')

@section('page_title', $returnRequest->return_number)
@section('heading', $returnRequest->return_number)

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.returns.index') }}">Back to returns</a>
@endsection

@section('content')
@php
    $statusTone = static fn (?string $status): string => match ($status) {
        \App\Models\ReturnRequest::STATUS_APPROVED,
        \App\Models\ReturnRequest::STATUS_COMPLETED,
        \App\Models\ReturnRequest::STATUS_REFUNDED => 'is-positive',
        \App\Models\ReturnRequest::STATUS_REJECTED,
        \App\Models\ReturnRequest::STATUS_CANCELLED => 'is-danger',
        \App\Models\ReturnRequest::STATUS_REQUESTED,
        \App\Models\ReturnRequest::STATUS_UNDER_REVIEW => 'is-pending',
        null, '' => 'is-empty',
        default => 'is-neutral',
    };

    $formatStatus = static fn (?string $status): string => $status ? ($statuses[$status] ?? ucfirst(str_replace('_', ' ', $status))) : '-';
    $customerEmail = $returnRequest->customer?->email ?: $returnRequest->order?->customer_email;
@endphp

<div class="admin-return-detail-grid">
    <section class="admin-card admin-return-detail-card">
        <div class="admin-card-header admin-return-card-header">
            <h2>Request details</h2>
        </div>
        <div class="admin-return-detail-list">
            <div class="admin-return-detail-item">
                <span>Order</span>
                <strong><a href="{{ route('admin.orders.show', $returnRequest->order) }}">{{ $returnRequest->order?->order_number }}</a></strong>
            </div>
            <div class="admin-return-detail-item">
                <span>Customer</span>
                <strong>{{ $customerEmail ?: '-' }}</strong>
            </div>
            <div class="admin-return-detail-item">
                <span>Type</span>
                <strong>
                    <span class="admin-return-type-badge {{ $returnRequest->request_type === \App\Models\ReturnRequest::TYPE_EXCHANGE ? 'is-exchange' : 'is-return' }}">
                        {{ ucfirst($returnRequest->request_type) }}
                    </span>
                </strong>
            </div>
            <div class="admin-return-detail-item">
                <span>Status</span>
                <strong><span class="admin-return-status-badge {{ $statusTone((string) $returnRequest->status) }}">{{ $returnRequest->statusLabel() }}</span></strong>
            </div>
            <div class="admin-return-detail-item">
                <span>Reason</span>
                <strong>{{ $returnRequest->reason }}</strong>
            </div>
            <div class="admin-return-detail-item">
                <span>Refund</span>
                <strong class="admin-return-refund-value">
                    {{ $returnRequest->refund_amount ? '₹' . number_format((float) $returnRequest->refund_amount, 0) : '-' }}
                    <small>{{ $returnRequest->refund_method ? str_replace('_', ' ', ucfirst($returnRequest->refund_method)) : 'Not selected' }}</small>
                </strong>
            </div>
            <div class="admin-return-detail-item admin-return-detail-span">
                <span>Customer note</span>
                <strong>{{ $returnRequest->customer_note ?: '-' }}</strong>
            </div>
            <div class="admin-return-detail-item admin-return-detail-span">
                <span>Courier</span>
                <strong>{{ $returnRequest->courier_name ?: '-' }}{{ $returnRequest->tracking_number ? ' · ' . $returnRequest->tracking_number : '' }}</strong>
            </div>
        </div>
    </section>

    <section class="admin-card admin-return-actions-card">
        <div class="admin-card-header admin-return-card-header">
            <h2>Quick actions</h2>
        </div>
        <div class="admin-return-actions-body">
            <form class="admin-form admin-return-action-form" method="POST" action="{{ route('admin.returns.approve', $returnRequest) }}">
                @csrf
                @method('PATCH')
                <div>
                    <h3>Approve request</h3>
                    <label for="approve-admin-note">Approval note</label>
                    <input id="approve-admin-note" name="admin_note" type="text" placeholder="Optional note">
                </div>
                <div class="admin-return-action-row">
                    <button type="submit" class="admin-return-action-button">Approve</button>
                </div>
            </form>
            <form class="admin-form admin-return-action-form admin-return-action-form--danger" method="POST" action="{{ route('admin.returns.reject', $returnRequest) }}">
                @csrf
                @method('PATCH')
                <div>
                    <h3>Reject request</h3>
                    <label for="reject-reason">Reject reason</label>
                    <textarea id="reject-reason" name="rejection_reason" rows="2" required></textarea>
                </div>
                <div class="admin-return-action-row">
                    <button type="submit" class="admin-return-action-button admin-return-action-button--danger">Reject</button>
                </div>
            </form>
        </div>
    </section>
</div>

<section class="admin-card admin-return-lifecycle-card">
    <div class="admin-card-header admin-return-card-header">
        <h2>Lifecycle update</h2>
    </div>
    <form class="admin-form admin-return-lifecycle-form" method="POST" action="{{ route('admin.returns.status', $returnRequest) }}">
        @csrf
        @method('PATCH')
        <div class="admin-return-lifecycle-grid">
            <fieldset class="admin-return-fieldset">
                <legend>Status & Refund</legend>
                <div class="admin-return-field-grid">
                    <div>
                        <label for="status">New status</label>
                        <select id="status" name="status" required>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($returnRequest->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="refund_method">Refund method</label>
                        <select id="refund_method" name="refund_method">
                            <option value="">No change</option>
                            <option value="original_payment" @selected($returnRequest->refund_method === 'original_payment')>Original Payment</option>
                            <option value="manual" @selected($returnRequest->refund_method === 'manual')>Manual</option>
                            <option value="store_credit" @selected($returnRequest->refund_method === 'store_credit')>Store Credit</option>
                        </select>
                    </div>
                    <div>
                        <label for="refund_amount">Refund amount</label>
                        <input id="refund_amount" name="refund_amount" type="number" min="0" step="0.01" value="{{ $returnRequest->refund_amount }}">
                    </div>
                </div>
            </fieldset>

            <fieldset class="admin-return-fieldset">
                <legend>Pickup & Courier</legend>
                <div class="admin-return-field-grid">
                    <div>
                        <label for="pickup_date">Pickup date</label>
                        <input id="pickup_date" name="pickup_date" type="date" value="{{ $returnRequest->pickup_date?->format('Y-m-d') }}">
                    </div>
                    <div>
                        <label for="courier_name">Courier</label>
                        <input id="courier_name" name="courier_name" type="text" value="{{ $returnRequest->courier_name }}">
                    </div>
                </div>
            </fieldset>

            <fieldset class="admin-return-fieldset">
                <legend>Tracking</legend>
                <div class="admin-return-field-grid">
                    <div>
                        <label for="tracking_number">Tracking number</label>
                        <input id="tracking_number" name="tracking_number" type="text" value="{{ $returnRequest->tracking_number }}">
                    </div>
                    <div>
                        <label for="tracking_url">Tracking URL</label>
                        <input id="tracking_url" name="tracking_url" type="url" value="{{ $returnRequest->tracking_url }}">
                    </div>
                    <div>
                        <label for="return_shipment_id">Return shipment ID</label>
                        <input id="return_shipment_id" name="return_shipment_id" type="text" value="{{ $returnRequest->return_shipment_id }}">
                    </div>
                </div>
            </fieldset>

            <fieldset class="admin-return-fieldset admin-return-fieldset--note">
                <legend>Admin Note</legend>
                <label for="admin_note">Admin note / history note</label>
                <textarea id="admin_note" name="admin_note" rows="2">{{ $returnRequest->admin_note }}</textarea>
            </fieldset>
        </div>
        <div class="admin-return-update-actions">
            <button type="submit" class="admin-return-action-button">Update Status</button>
        </div>
    </form>
</section>

<section class="admin-card admin-return-items-card">
    <div class="admin-card-header admin-return-card-header">
        <h2>Items</h2>
    </div>
    @if ($returnRequest->items->count() > 0)
        <div class="admin-table-wrap admin-return-detail-table-wrap">
            <table class="admin-table admin-return-items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Reason</th>
                        <th>Exchange</th>
                        <th>Image</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($returnRequest->items as $item)
                        @php
                            $productImage = $item->variant?->resolved_main_image_url ?: $item->product?->resolved_main_image_url;
                            $itemImage = $item->image_path ? asset('storage/' . $item->image_path) : null;
                            $variantLabel = trim(collect([$item->variant?->color_name, $item->variant?->size_label])->filter()->implode(' / '));
                            $exchangeLabel = $item->exchangeVariant
                                ? trim(collect([$item->exchangeVariant->color_name, $item->exchangeVariant->size_label])->filter()->implode(' / '))
                                : trim(collect([$item->exchange_color, $item->exchange_size])->filter()->implode(' / '));
                        @endphp
                        <tr>
                            <td>
                                <div class="admin-return-item-cell">
                                    <span class="admin-return-item-thumb">
                                        @if ($productImage)
                                            <img src="{{ $productImage }}" alt="">
                                        @else
                                            <span>{{ strtoupper(substr((string) ($item->orderItem?->product_name_snapshot ?: $item->product?->name ?: 'A'), 0, 1)) }}</span>
                                        @endif
                                    </span>
                                    <span class="admin-return-item-copy">
                                        <strong>{{ $item->orderItem?->product_name_snapshot ?: $item->product?->name }}</strong>
                                        <small>{{ $variantLabel ?: '-' }} · {{ $item->sku ?: '-' }}</small>
                                    </span>
                                </div>
                            </td>
                            <td class="admin-return-qty">{{ $item->quantity }}</td>
                            <td>
                                <span class="admin-return-type-badge is-return">{{ $item->reason }}</span>
                                @if ($item->condition_note)
                                    <small class="admin-return-note-line">{{ $item->condition_note }}</small>
                                @endif
                            </td>
                            <td>{{ $exchangeLabel ?: '-' }}</td>
                            <td>
                                @if ($itemImage)
                                    <a class="admin-return-upload-preview" href="{{ $itemImage }}" target="_blank" rel="noopener">
                                        <img src="{{ $itemImage }}" alt="">
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="admin-return-empty">
            <strong>No return items found.</strong>
        </div>
    @endif
</section>

<section class="admin-card admin-return-history-card">
    <div class="admin-card-header admin-return-card-header">
        <h2>Status history</h2>
    </div>
    @if ($returnRequest->histories->count() > 0)
        <div class="admin-return-timeline">
            @foreach ($returnRequest->histories->sortByDesc('created_at') as $history)
                <article class="admin-return-timeline-item">
                    <div class="admin-return-timeline-marker"></div>
                    <div class="admin-return-timeline-content">
                        <div class="admin-return-timeline-head">
                            <time>{{ ist_datetime($history->created_at) }}</time>
                            <span>{{ ucfirst($history->changed_by_type) }}</span>
                        </div>
                        <div class="admin-return-transition">
                            <span class="admin-return-status-badge {{ $statusTone($history->old_status) }}">{{ $formatStatus($history->old_status) }}</span>
                            <span class="admin-return-transition-arrow">to</span>
                            <span class="admin-return-status-badge {{ $statusTone($history->new_status) }}">{{ $formatStatus($history->new_status) }}</span>
                        </div>
                        <p>{{ $history->note ?: '-' }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="admin-return-empty">
            <strong>No status history yet.</strong>
        </div>
    @endif
</section>
@endsection

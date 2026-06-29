@extends('layouts.admin')

@section('page_title', 'Contact Enquiries')
@section('heading', 'Contact Enquiries')

@section('topbar_actions')
    <span class="admin-link-button">{{ $enquiries->total() }} enquiries</span>
@endsection

@section('content')
@php
    $statusCounts = [
        'all' => \App\Models\ContactEnquiry::query()->count(),
        'new' => \App\Models\ContactEnquiry::query()->where('status', \App\Models\ContactEnquiry::STATUS_NEW)->count(),
        'read' => \App\Models\ContactEnquiry::query()->where('status', \App\Models\ContactEnquiry::STATUS_READ)->count(),
        'replied' => \App\Models\ContactEnquiry::query()->where('status', \App\Models\ContactEnquiry::STATUS_REPLIED)->count(),
    ];
    $statuses = ['all' => 'All', 'new' => 'New', 'read' => 'Read', 'replied' => 'Replied'];

    $statusTone = static fn (string $status): string => match ($status) {
        \App\Models\ContactEnquiry::STATUS_NEW => 'is-pending',
        \App\Models\ContactEnquiry::STATUS_REPLIED => 'is-positive',
        default => 'is-neutral',
    };
@endphp

<section class="admin-card admin-contact-filter-card">
    <div class="admin-card-header admin-contact-card-header">
        <div class="admin-contact-chip-row">
            @foreach ($statuses as $key => $label)
                <a class="admin-contact-chip {{ $status === $key ? 'is-active' : '' }}" href="{{ route('admin.contact-enquiries.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}">
                    <span>{{ $label }}</span>
                    <strong>{{ number_format($statusCounts[$key]) }}</strong>
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('admin.contact-enquiries.index') }}" class="admin-form admin-contact-search-form">
        <input type="hidden" name="status" value="{{ $status !== 'all' ? $status : '' }}">
        <div class="admin-contact-search-grid">
            <div class="admin-contact-search-field">
                <label for="enquiry-search">Search</label>
                <input id="enquiry-search" name="search" value="{{ $search }}" placeholder="Name, email, phone or subject">
            </div>
            <div class="admin-contact-search-actions">
                <button class="admin-contact-search-button" type="submit">Filter</button>
                <a class="admin-link-button admin-contact-search-button admin-contact-search-clear" href="{{ route('admin.contact-enquiries.index') }}">Reset</a>
            </div>
        </div>
    </form>
</section>

<section class="admin-card admin-contact-table-card">
    <div class="admin-card-header admin-contact-card-header">
        <h2>Enquiries</h2>
        <span class="admin-contact-count">{{ number_format($enquiries->total()) }} found</span>
    </div>

    @if ($enquiries->count() > 0)
        <div class="admin-table-wrap admin-contact-table-wrap">
            <table class="admin-table admin-contact-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($enquiries as $enquiry)
                        <tr>
                            <td>
                                <strong class="admin-contact-customer">{{ $enquiry->name }}</strong>
                                <span class="admin-contact-muted">{{ $enquiry->email }}</span>
                            </td>
                            <td><span class="admin-contact-subject">{{ $enquiry->subject }}</span></td>
                            <td><span class="admin-contact-status-badge {{ $statusTone((string) $enquiry->status) }}">{{ ucfirst($enquiry->status) }}</span></td>
                            <td>{{ ist_datetime($enquiry->created_at) }}</td>
                            <td class="text-end">
                                @include('admin.partials.action-icons', [
                                    'label' => 'Enquiry actions',
                                    'viewRoute' => route('admin.contact-enquiries.show', $enquiry),
                                    'viewLabel' => 'View enquiry',
                                ])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="admin-contact-empty">
            <strong>No contact enquiries found</strong>
            <span>Try adjusting the status filter or search term.</span>
        </div>
    @endif

    @if ($enquiries->hasPages())
        <div class="admin-pagination">
            {{ $enquiries->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection

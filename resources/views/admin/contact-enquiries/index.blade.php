@extends('layouts.admin')

@section('page_title', 'Contact Enquiries')
@section('heading', 'Contact Enquiries')

@section('topbar_actions')
    <span class="admin-link-button">{{ $enquiries->total() }} enquiries</span>
@endsection

@section('content')
@php
    $statuses = ['all' => 'All', 'new' => 'New', 'read' => 'Read', 'replied' => 'Replied'];
@endphp

<section class="admin-card">
    <div class="admin-card-header admin-card-header--controls-only">
        <div class="admin-review-chip-row">
            @foreach ($statuses as $key => $label)
                <a class="admin-review-chip {{ $status === $key ? 'is-active' : '' }}" href="{{ route('admin.contact-enquiries.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('admin.contact-enquiries.index') }}" class="admin-form mb-3">
        <input type="hidden" name="status" value="{{ $status !== 'all' ? $status : '' }}">
        <div class="admin-form-grid">
            <div>
                <label for="enquiry-search">Search</label>
                <input id="enquiry-search" name="search" value="{{ $search }}" placeholder="Name, email, phone or subject">
            </div>
            <div class="admin-form-actions align-self-end">
                <button type="submit">Search</button>
                <a class="admin-link-button" href="{{ route('admin.contact-enquiries.index') }}">Clear</a>
            </div>
        </div>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table">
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
                @forelse ($enquiries as $enquiry)
                    <tr>
                        <td>
                            <strong class="d-block">{{ $enquiry->name }}</strong>
                            <span class="admin-muted">{{ $enquiry->email }}</span>
                        </td>
                        <td>{{ $enquiry->subject }}</td>
                        <td><span class="admin-badge {{ $enquiry->status === 'new' ? 'admin-badge-dark' : '' }}">{{ ucfirst($enquiry->status) }}</span></td>
                        <td>{{ $enquiry->created_at?->format('d M Y') }}</td>
                        <td class="text-end">
                            @include('admin.partials.action-icons', [
                                'label' => 'Enquiry actions',
                                'viewRoute' => route('admin.contact-enquiries.show', $enquiry),
                                'viewLabel' => 'View enquiry',
                            ])
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center admin-muted py-4">No contact enquiries found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($enquiries->hasPages())
        <div class="admin-pagination">
            {{ $enquiries->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection

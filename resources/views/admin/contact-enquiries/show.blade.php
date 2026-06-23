@extends('layouts.admin')

@section('page_title', 'View Enquiry')
@section('heading', 'View Enquiry')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.contact-enquiries.index') }}">Back</a>
@endsection

@section('content')
<section class="admin-card">
    <div class="admin-card-header">
        <div>
            <p class="admin-kicker mb-1">Contact enquiry</p>
            <h2>{{ $enquiry->subject }}</h2>
        </div>
        <div class="admin-card-actions">
            <span class="admin-badge {{ $enquiry->status === 'new' ? 'admin-badge-dark' : '' }}">{{ ucfirst($enquiry->status) }}</span>
        </div>
    </div>

    <div class="admin-details-grid">
        <article class="admin-detail-card">
            <span class="admin-detail-label">Name</span>
            <strong class="admin-detail-value">{{ $enquiry->name }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Email</span>
            <strong class="admin-detail-value">{{ $enquiry->email }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Phone</span>
            <strong class="admin-detail-value">{{ $enquiry->phone }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Submitted</span>
            <strong class="admin-detail-value">{{ $enquiry->created_at?->format('d M Y, h:i A') }}</strong>
        </article>
    </div>

    <div class="admin-review-panel mt-4">
        <div class="admin-review-panel-header">
            <h3 class="mb-0">Message</h3>
        </div>
        <p class="admin-review-message">{{ $enquiry->message }}</p>
    </div>

    <div class="admin-form-actions mt-4">
        <form method="POST" action="{{ route('admin.contact-enquiries.read', $enquiry) }}">
            @csrf
            @method('PATCH')
            <button type="submit">Mark as Read</button>
        </form>
        <form method="POST" action="{{ route('admin.contact-enquiries.replied', $enquiry) }}">
            @csrf
            @method('PATCH')
            <button type="submit">Mark as Replied</button>
        </form>
    </div>
</section>
@endsection

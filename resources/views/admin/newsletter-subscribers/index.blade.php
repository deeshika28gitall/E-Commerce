@extends('layouts.admin')

@section('page_title', 'Newsletter Subscribers')
@section('heading', 'Newsletter Subscribers')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.newsletter-subscribers.export', request()->query()) }}">Export CSV</a>
@endsection

@section('content')
<section class="admin-card newsletter-subscribers-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <div class="admin-card-actions">
            <span class="admin-muted">{{ $subscribers->total() }} subscribers</span>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.newsletter-subscribers.index') }}" class="admin-form newsletter-subscribers-search">
        <div class="admin-form-grid">
            <div>
                <label for="subscriber-search">Search by email</label>
                <input id="subscriber-search" name="search" value="{{ $search }}" placeholder="customer@example.com">
            </div>
            <div class="admin-form-actions align-self-end">
                <button type="submit">Search</button>
                <a class="admin-link-button" href="{{ route('admin.newsletter-subscribers.index') }}">Clear</a>
            </div>
        </div>
    </form>

    <div class="admin-table-wrap newsletter-subscribers-table-wrap">
        <table class="admin-table newsletter-subscribers-table">
            <thead>
                <tr>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Subscribed</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subscribers as $subscriber)
                    <tr>
                        <td><strong>{{ $subscriber->email }}</strong></td>
                        <td><span class="admin-badge {{ $subscriber->status === 'active' ? 'admin-badge-dark' : '' }}">{{ ucfirst($subscriber->status) }}</span></td>
                        <td>{{ $subscriber->subscribed_at?->format('d M Y, h:i A') ?? '-' }}</td>
                        <td>{{ $subscriber->created_at?->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center admin-muted py-4">No newsletter subscribers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($subscribers->hasPages())
        <div class="admin-pagination">
            {{ $subscribers->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection

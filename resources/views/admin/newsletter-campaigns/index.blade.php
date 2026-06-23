@extends('layouts.admin')

@section('page_title', 'Newsletter Campaigns')
@section('heading', 'Newsletter Campaigns')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.newsletter-campaigns.create') }}">Create campaign</a>
@endsection

@section('content')
<section class="admin-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <div class="admin-card-actions">
            <span class="admin-muted">{{ $campaigns->total() }} campaigns</span>
        </div>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Sent</th>
                    <th>Failed</th>
                    <th>Sent at</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($campaigns as $campaign)
                    <tr>
                        <td><strong>{{ $campaign->subject }}</strong></td>
                        <td><span class="admin-badge {{ $campaign->status === 'sent' ? 'admin-badge-dark' : '' }}">{{ ucfirst($campaign->status) }}</span></td>
                        <td>{{ $campaign->total_recipients }}</td>
                        <td>{{ $campaign->sent_count }}</td>
                        <td>{{ $campaign->failed_count }}</td>
                        <td>{{ $campaign->sent_at?->format('d M Y, h:i A') ?? '-' }}</td>
                        <td class="text-end">
                            <div class="admin-actions-cell admin-action-icons newsletter-campaign-actions" role="group" aria-label="Campaign actions">
                                <a
                                    class="admin-action-btn admin-action-btn-view"
                                    href="{{ route('admin.newsletter-campaigns.show', $campaign) }}"
                                    aria-label="View campaign"
                                    title="View campaign"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M2.1 12c1.8-4.4 6-7.4 9.9-7.4S20.1 7.6 21.9 12c-1.8 4.4-6 7.4-9.9 7.4S3.9 16.4 2.1 12Zm9.9-4.4A4.4 4.4 0 1 0 16.4 12a4.4 4.4 0 0 0-4.4-4.4Zm0 2.1A2.3 2.3 0 1 1 9.7 12a2.3 2.3 0 0 1 2.3-2.3Z" fill="currentColor"/>
                                    </svg>
                                    <span class="visually-hidden">View campaign</span>
                                </a>
                                <button
                                    class="admin-action-btn admin-action-btn-delete"
                                    type="button"
                                    data-newsletter-campaign-delete-trigger
                                    data-delete-url="{{ route('admin.newsletter-campaigns.destroy', $campaign) }}"
                                    data-campaign-subject="{{ $campaign->subject }}"
                                    aria-label="Delete campaign"
                                    title="Delete campaign"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M9 3.75h6l.75 1.5H21v1.5h-1l-1 12A2.25 2.25 0 0 1 16.75 21H7.25A2.25 2.25 0 0 1 5 18.75l-1-12H3v-1.5h5.25L9 3.75Zm.94 0-.3.6h4.72l-.3-.6H9.94ZM8.5 8.25v8.5h1.5v-8.5h-1.5Zm5.5 0h-1.5v8.5H14v-8.5Z" fill="currentColor"/>
                                    </svg>
                                    <span class="visually-hidden">Delete campaign</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center admin-muted py-4">No newsletter campaigns found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($campaigns->hasPages())
        <div class="admin-pagination">
            {{ $campaigns->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>

@include('admin.newsletter-campaigns._delete_confirm_modal')
@endsection

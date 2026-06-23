@extends('layouts.admin')

@section('page_title', 'View Newsletter Campaign')
@section('heading', 'View Newsletter Campaign')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.newsletter-campaigns.index') }}">Back</a>
@endsection

@section('content')
<section class="admin-card newsletter-campaign-detail-card">
    <div class="admin-card-header">
        <div>
            <p class="admin-kicker mb-1">Campaign</p>
            <h2>{{ $campaign->subject }}</h2>
        </div>
        <div class="admin-card-actions">
            <span class="admin-badge {{ $campaign->status === 'sent' ? 'admin-badge-dark' : '' }}">{{ ucfirst($campaign->status) }}</span>
        </div>
    </div>

    <div class="newsletter-campaign-summary">
        <article class="newsletter-campaign-summary-item">
            <span class="admin-detail-label">Total recipients</span>
            <strong class="admin-detail-value">{{ $campaign->total_recipients }}</strong>
        </article>
        <article class="newsletter-campaign-summary-item">
            <span class="admin-detail-label">Sent</span>
            <strong class="admin-detail-value">{{ $campaign->sent_count }}</strong>
        </article>
        <article class="newsletter-campaign-summary-item">
            <span class="admin-detail-label">Failed</span>
            <strong class="admin-detail-value">{{ $campaign->failed_count }}</strong>
        </article>
        <article class="newsletter-campaign-summary-item">
            <span class="admin-detail-label">Sent at</span>
            <strong class="admin-detail-value">{{ $campaign->sent_at?->format('d M Y, h:i A') ?? '-' }}</strong>
        </article>
    </div>

    <div class="newsletter-campaign-preview">
        <div class="newsletter-campaign-preview-header">
            <p class="admin-kicker mb-1">Email preview</p>
            <h3>{{ $campaign->title ?: 'Campaign message' }}</h3>
        </div>
        <p class="newsletter-campaign-preview-body">{{ $campaign->body }}</p>
    </div>

    <div class="admin-form-actions newsletter-campaign-detail-actions">
        @if ($campaign->isSendable())
            <form method="POST" action="{{ route('admin.newsletter-campaigns.send', $campaign) }}">
                @csrf
                <button
                    type="submit"
                    data-newsletter-campaign-send-trigger
                    data-active-subscriber-count="{{ $activeSubscriberCount }}"
                >Send to subscribers</button>
            </form>
        @else
            <span class="admin-muted">Campaign sending is complete or already in progress.</span>
        @endif
    </div>
</section>

@include('admin.newsletter-campaigns._send_confirm_modal')

<section class="admin-card newsletter-campaign-logs-card mt-3">
    <div class="accordion accordion-flush" id="newsletterCampaignLogsAccordion">
        <div class="accordion-item">
            <h2 class="accordion-header" id="newsletterCampaignLogsHeading">
                <button class="accordion-button collapsed newsletter-campaign-logs-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#newsletterCampaignLogsBody" aria-expanded="false" aria-controls="newsletterCampaignLogsBody">
                    <span>
                        <span class="admin-kicker d-block mb-1">Delivery</span>
                        Delivery Logs ({{ $campaign->logs_count }} {{ \Illuminate\Support\Str::plural('record', $campaign->logs_count) }})
                    </span>
                </button>
            </h2>
            <div id="newsletterCampaignLogsBody" class="accordion-collapse collapse" aria-labelledby="newsletterCampaignLogsHeading" data-bs-parent="#newsletterCampaignLogsAccordion">
                <div class="accordion-body newsletter-campaign-logs-body">
                    <div class="admin-table-wrap">
                        <table class="admin-table newsletter-campaign-logs-table">
                            <thead>
                                <tr>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Error</th>
                                    <th>Sent at</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($logs as $log)
                                    <tr>
                                        <td><strong>{{ $log->email }}</strong></td>
                                        <td><span class="admin-badge {{ $log->status === 'sent' ? 'admin-badge-dark' : '' }}">{{ ucfirst($log->status) }}</span></td>
                                        <td>{{ $log->error_message ? \Illuminate\Support\Str::limit($log->error_message, 80) : '-' }}</td>
                                        <td>{{ $log->sent_at?->format('d M Y, h:i A') ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center admin-muted py-3">No delivery logs yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($logs->hasPages())
                        <div class="admin-pagination newsletter-campaign-logs-pagination">
                            {{ $logs->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

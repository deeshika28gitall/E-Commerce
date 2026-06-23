<div class="admin-form-grid">
    <div>
        <label for="campaign-subject">Subject</label>
        <input
            id="campaign-subject"
            name="subject"
            value="{{ old('subject', $campaign->subject) }}"
            maxlength="191"
            required
            placeholder="New festive edits are here"
        >
        @error('subject')
            <p class="admin-field-error">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="campaign-title">Title</label>
        <input
            id="campaign-title"
            name="title"
            value="{{ old('title', $campaign->title) }}"
            maxlength="191"
            placeholder="A festive wardrobe refresh"
        >
        @error('title')
            <p class="admin-field-error">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="newsletter-campaign-body-row">
    <label for="campaign-body">Body/message</label>
    <textarea id="campaign-body" name="body" rows="12" required placeholder="Write the campaign message here.">{{ old('body', $campaign->body) }}</textarea>
    @error('body')
        <p class="admin-field-error">{{ $message }}</p>
    @enderror
    <p class="admin-field-help">This message is sent to active newsletter subscribers only.</p>
</div>

<div class="admin-variant-section newsletter-campaign-test-row">
    <label for="campaign-test-email">Test email</label>
    <input
        id="campaign-test-email"
        name="test_email"
        type="email"
        value="{{ old('test_email') }}"
        placeholder="you@example.com"
    >
    @error('test_email')
        <p class="admin-field-error">{{ $message }}</p>
    @enderror
    <p class="admin-field-help">Send a preview before sending to every active subscriber.</p>
</div>

<div class="admin-form-actions">
    <button type="submit" name="action" value="draft">Save as draft</button>
    <button type="submit" formaction="{{ route('admin.newsletter-campaigns.test-send') }}" formmethod="POST">Send test email</button>
    <button
        type="submit"
        name="action"
        value="send"
        data-newsletter-campaign-send-trigger
        data-active-subscriber-count="{{ $activeSubscriberCount ?? 0 }}"
    >Send to subscribers</button>
    <a class="admin-link-button" href="{{ route('admin.newsletter-campaigns.index') }}">Cancel</a>
</div>

@include('admin.newsletter-campaigns._send_confirm_modal')

<div class="admin-campaign-confirm" data-newsletter-campaign-confirm hidden>
    <div class="admin-campaign-confirm-backdrop" data-newsletter-campaign-confirm-close></div>
    <section
        class="admin-campaign-confirm-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="newsletter-campaign-confirm-title"
        aria-describedby="newsletter-campaign-confirm-description"
        tabindex="-1"
    >
        <div class="admin-campaign-confirm-mark" aria-hidden="true">A</div>
        <p class="admin-kicker mb-2">Campaign send</p>
        <h2 id="newsletter-campaign-confirm-title">Send newsletter campaign?</h2>
        <p id="newsletter-campaign-confirm-description" class="admin-campaign-confirm-message">
            This campaign will be sent to all active newsletter subscribers. This action cannot be undone.
        </p>
        <p class="admin-campaign-confirm-count" data-newsletter-campaign-confirm-count hidden></p>

        <div class="admin-campaign-confirm-actions">
            <button type="button" class="admin-campaign-confirm-cancel" data-newsletter-campaign-confirm-close>Cancel</button>
            <button type="button" class="admin-campaign-confirm-send" data-newsletter-campaign-confirm-submit>Send Campaign</button>
        </div>
    </section>
</div>

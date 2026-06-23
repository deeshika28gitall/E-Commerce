<div class="admin-campaign-delete-confirm" data-newsletter-campaign-delete-confirm hidden>
    <div class="admin-campaign-confirm-backdrop" data-newsletter-campaign-delete-close></div>
    <section
        class="admin-campaign-confirm-card admin-campaign-delete-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="newsletter-campaign-delete-title"
        aria-describedby="newsletter-campaign-delete-description"
        tabindex="-1"
    >
        <div class="admin-campaign-confirm-mark admin-campaign-delete-mark" aria-hidden="true">!</div>
        <p class="admin-kicker mb-2">Delete campaign</p>
        <h2 id="newsletter-campaign-delete-title">Delete Campaign?</h2>
        <p id="newsletter-campaign-delete-description" class="admin-campaign-confirm-message">
            Are you sure you want to delete this newsletter campaign?
            <br>
            This action cannot be undone.
        </p>
        <p class="admin-campaign-confirm-count" data-newsletter-campaign-delete-subject hidden></p>

        <form method="POST" action="#" data-newsletter-campaign-delete-form>
            @csrf
            @method('DELETE')
            <div class="admin-campaign-confirm-actions">
                <button type="button" class="admin-campaign-confirm-cancel" data-newsletter-campaign-delete-close>Cancel</button>
                <button type="submit" class="admin-campaign-confirm-send admin-campaign-delete-submit">Delete Campaign</button>
            </div>
        </form>
    </section>
</div>

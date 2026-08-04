@php
    $footerBrand = \App\Support\PageCms::section('footer', 'brand');
    $footerShop = \App\Support\PageCms::section('footer', 'shop_links');
    $footerCollections = \App\Support\PageCms::section('footer', 'collection_links');
    $socialLabels = [
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn',
        'x' => 'X (Twitter)',
        'pinterest' => 'Pinterest',
    ];
    $socialIcons = [
        'instagram' => '<path d="M7.2 2.8h9.6a4.4 4.4 0 0 1 4.4 4.4v9.6a4.4 4.4 0 0 1-4.4 4.4H7.2a4.4 4.4 0 0 1-4.4-4.4V7.2a4.4 4.4 0 0 1 4.4-4.4Zm0 2A2.4 2.4 0 0 0 4.8 7.2v9.6a2.4 2.4 0 0 0 2.4 2.4h9.6a2.4 2.4 0 0 0 2.4-2.4V7.2a2.4 2.4 0 0 0-2.4-2.4H7.2Zm4.8 3.1a4.1 4.1 0 1 1 0 8.2 4.1 4.1 0 0 1 0-8.2Zm0 2a2.1 2.1 0 1 0 0 4.2 2.1 2.1 0 0 0 0-4.2Zm4.35-2.25a1 1 0 1 1 0 2.01 1 1 0 0 1 0-2.01Z"/>',
        'facebook' => '<path d="M14.05 21.5v-8.66h2.9l.44-3.38h-3.34V7.31c0-.98.27-1.65 1.68-1.65h1.8V2.64a24.1 24.1 0 0 0-2.62-.14c-2.6 0-4.37 1.58-4.37 4.49v2.47H7.6v3.38h2.94v8.66h3.51Z"/>',
        'youtube' => '<path d="M21.35 7.04a2.7 2.7 0 0 0-1.9-1.91C17.78 4.68 12 4.68 12 4.68s-5.78 0-7.45.45a2.7 2.7 0 0 0-1.9 1.91A28.1 28.1 0 0 0 2.2 12c0 1.7.15 3.35.45 4.96a2.7 2.7 0 0 0 1.9 1.91c1.67.45 7.45.45 7.45.45s5.78 0 7.45-.45a2.7 2.7 0 0 0 1.9-1.91c.3-1.61.45-3.26.45-4.96 0-1.7-.15-3.35-.45-4.96ZM10.04 15.16V8.84L15.27 12l-5.23 3.16Z"/>',
        'linkedin' => '<path d="M6.94 8.9H3.73v10.34h3.21V8.9ZM5.34 7.49a1.86 1.86 0 1 0 0-3.72 1.86 1.86 0 0 0 0 3.72Zm13.9 11.75v-5.67c0-3.04-1.62-4.45-3.78-4.45a3.26 3.26 0 0 0-2.95 1.62h-.04V8.9H9.39v10.34h3.2v-5.12c0-1.35.26-2.66 1.93-2.66 1.65 0 1.68 1.54 1.68 2.75v5.03h3.04Z"/>',
        'x' => '<path d="M13.7 10.62 20.36 3h-1.58L13 9.61 8.38 3H3.06l6.98 9.99L3.06 21h1.58l6.1-6.98L15.62 21h5.32l-7.24-10.38Zm-2.16 2.47-.71-1L5.2 4.17h2.42l4.55 6.4.7 1 5.91 8.32h-2.42l-4.82-6.8Z"/>',
        'pinterest' => '<path d="M12.13 2.5C6.9 2.5 4.2 6.24 4.2 9.36c0 1.9.72 3.58 2.26 4.21.25.1.48 0 .55-.28l.22-.9c.07-.28.04-.38-.16-.62-.45-.53-.74-1.22-.74-2.19 0-2.79 2.09-5.29 5.44-5.29 2.97 0 4.6 1.82 4.6 4.24 0 3.19-1.41 5.88-3.5 5.88-1.16 0-2.02-.96-1.74-2.13.33-1.4.98-2.91.98-3.92 0-.9-.49-1.66-1.49-1.66-1.18 0-2.13 1.22-2.13 2.86 0 1.04.35 1.75.35 1.75l-1.42 6.02c-.42 1.78-.06 3.96-.03 4.18.02.13.19.16.27.06.11-.15 1.51-1.87 1.99-3.59.13-.49.78-3.04.78-3.04.39.74 1.52 1.39 2.72 1.39 3.58 0 6.01-3.27 6.01-7.64 0-3.31-2.8-6.39-7.06-6.39Z"/>',
    ];
    $socialLinks = collect($socialLabels)
        ->mapWithKeys(fn ($label, $key) => [$key => trim((string) data_get($company->social_links ?? [], $key))])
        ->filter();
@endphp

<footer class="footer-shell mt-5" id="footer" data-cms-section="footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="d-flex align-items-center gap-3 mb-3">
                    @if (($company ?? null)?->logoUrl())
                        <img class="brand-mark brand-logo-image" src="{{ $company->logoUrl() }}" alt="{{ $company->company_name }} logo">
                    @else
                        <span class="brand-mark fw-bold">{{ strtoupper(substr($company->company_name ?? config('app.name', 'Aaranya'), 0, 1)) }}</span>
                    @endif
                    <div>
                        <strong class="d-block fs-4 text-white display-font">{{ $company->company_name ?? ($footerBrand['title'] ?? config('app.name', 'Aaranya')) }}</strong>
                        <span class="small text-uppercase letter-spacing">{{ $company->brand_tagline ?: ($footerBrand['badge_text'] ?? 'Premium Indian fashion') }}</span>
                    </div>
                </div>
                <p class="mb-3" data-cms-path="footer.brand.short_description">
                    {{ $footerBrand['short_description'] ?? 'Elevated ethnic and contemporary fashion for men and women, curated for festive moments, weddings, workdays, and weekend edits.' }}
                </p>
                <div class="d-flex flex-wrap gap-2" data-cms-list="footer.brand.extra_data.trust_badges" data-cms-list-type="badges">
                    @foreach (data_get($footerBrand, 'extra_data.trust_badges', ['Secure payments', 'Fast dispatch', 'Easy returns']) as $badge)
                        <span class="pill bg-transparent text-white border border-light-subtle">{{ $badge }}</span>
                    @endforeach
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="h6 text-uppercase text-white mb-3" data-cms-path="footer.shop_links.title">{{ $footerShop['title'] ?? 'Shop' }}</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0" data-cms-list="footer.shop_links.extra_data.items" data-cms-list-type="links">
                    @foreach (data_get($footerShop, 'extra_data.items', []) as $item)
                        <li><a href="{{ $item['link'] ?? '#' }}">{{ $item['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="h6 text-uppercase text-white mb-3" data-cms-path="footer.collection_links.title">{{ $footerCollections['title'] ?? 'Collections' }}</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0" data-cms-list="footer.collection_links.extra_data.items" data-cms-list-type="links">
                    @foreach (data_get($footerCollections, 'extra_data.items', []) as $item)
                        <li><a href="{{ $item['link'] ?? '#' }}">{{ $item['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-lg-3">
                <h2 class="h6 text-uppercase text-white mb-3">Contact</h2>
                @if ($company->phoneNumbers())
                    <div class="mb-2">
                        <p class="mb-1">Phone</p>
                        @foreach ($company->phoneNumbers() as $phone)
                            <a class="d-block" href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a>
                        @endforeach
                    </div>
                @endif
                @if ($company->toll_free_number)
                    <p class="mb-2">Toll Free: <a href="tel:{{ preg_replace('/\s+/', '', $company->toll_free_number) }}">{{ $company->toll_free_number }}</a></p>
                @endif
                @if ($company->whatsAppNumbers())
                    <div class="mb-2">
                        <p class="mb-1">WhatsApp</p>
                        @foreach ($company->whatsAppNumbers() as $whatsApp)
                            <span class="d-block">{{ $whatsApp }}</span>
                        @endforeach
                    </div>
                @endif
                @if ($company->support_email)
                    <p class="mb-2">Email: <a href="mailto:{{ $company->support_email }}">{{ $company->support_email }}</a></p>
                @endif
                @if ($company->website)
                    <p class="mb-2">Website: <a href="{{ $company->website }}">{{ $company->websiteDisplay() }}</a></p>
                @endif
                @if ($company->formattedAddress())
                    <p class="mb-2">Address: {{ $company->formattedAddress() }}</p>
                @endif
                @if ($company->support_hours)
                    <p class="mb-2">Support Hours: {{ $company->support_hours }}</p>
                @endif
            </div>
            @if ($socialLinks->isNotEmpty())
                <div class="col-12 col-lg-2">
                    <h2 class="h6 text-uppercase text-white mb-3">Follow Us</h2>
                    <div class="footer-social-links">
                        @foreach ($socialLinks as $key => $link)
                            <a class="footer-social-link" href="{{ $link }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $socialLabels[$key] }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    {!! $socialIcons[$key] !!}
                                </svg>
                                <span class="footer-social-tooltip" role="tooltip">{{ $socialLabels[$key] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        <hr class="border-light-subtle my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 small">
            <span>&copy; {{ date('Y') }} {{ $company->company_name ?? config('app.name', 'Aaranya') }}. All rights reserved.</span>
            @if (!empty($footerBrand['image_url']) && \App\Support\PageCms::imageUrl($footerBrand['image_url']))
                <img
                    src="{{ \App\Support\PageCms::imageUrl($footerBrand['image_url']) }}"
                    alt="{{ $company->company_name ?? config('app.name', 'Aaranya') }} — developer branding"
                    class="footer-dev-brand-logo"
                >
            @else
                <span>Fashion storefront phase 1 build.</span>
            @endif

        </div>
    </div>
</footer>

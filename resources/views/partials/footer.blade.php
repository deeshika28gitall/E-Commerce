@php
    $footerBrand = \App\Support\PageCms::section('footer', 'brand');
    $footerShop = \App\Support\PageCms::section('footer', 'shop_links');
    $footerCollections = \App\Support\PageCms::section('footer', 'collection_links');
    $footerSupport = \App\Support\PageCms::section('footer', 'support');
    $footerSocial = \App\Support\PageCms::section('footer', 'social_links');
@endphp

<footer class="footer-shell mt-5" id="footer" data-cms-section="footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="brand-mark fw-bold">A</span>
                    <div>
                        <strong class="d-block fs-4 text-white display-font" data-cms-path="footer.brand.title">{{ $footerBrand['title'] ?? config('app.name', 'Aaranya') }}</strong>
                        <span class="small text-uppercase letter-spacing" data-cms-path="footer.brand.badge_text">{{ $footerBrand['badge_text'] ?? 'Premium Indian fashion' }}</span>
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
            <div class="col-lg-4">
                <h2 class="h6 text-uppercase text-white mb-3" data-cms-path="footer.support.title">{{ $footerSupport['title'] ?? 'Visit us' }}</h2>
                <p class="mb-2" data-cms-path="footer.support.short_description">{{ $footerSupport['short_description'] ?? 'Designed for a premium Indian shopping experience with a product-first layout and clear seasonal edits.' }}</p>
                <p class="mb-2" data-cms-path="footer.support.long_description">{{ $footerSupport['long_description'] ?? 'Email: support@aaranya.test' }}</p>
                <div class="d-flex flex-wrap gap-2" data-cms-list="footer.social_links.extra_data.items" data-cms-list-type="links">
                    @foreach (data_get($footerSocial, 'extra_data.items', []) as $social)
                        <a class="pill bg-transparent text-white border border-light-subtle" href="{{ $social['link'] ?? '#' }}">{{ $social['label'] ?? 'Social' }}</a>
                    @endforeach
                </div>
            </div>
        </div>
        <hr class="border-light-subtle my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 small">
            <span>&copy; {{ date('Y') }} {{ config('app.name', 'Aaranya') }}. All rights reserved.</span>
            <span>Fashion storefront phase 1 build.</span>
        </div>
    </div>
</footer>

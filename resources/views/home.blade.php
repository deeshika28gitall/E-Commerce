@extends('layouts.app')

@section('cms_page_key', 'homepage')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('homepage'))
@section('page_title', \App\Support\PageCms::value('homepage', 'hero', 'meta_title', 'Aaranya | Premium Indian Fashion for Men & Women'))
@section('meta_description', \App\Support\PageCms::value('homepage', 'hero', 'meta_description', 'Discover premium Indian fashion for men and women. Shop new arrivals, trending edits, festive collections, best sellers, and curated style picks at Aaranya.'))
@section('meta_keywords', \App\Support\PageCms::value('homepage', 'hero', 'meta_keywords', 'premium Indian fashion, women dresses, men kurtas, festive wear, new arrivals, best sellers, fashion store'))
@section('og_title', \App\Support\PageCms::value('homepage', 'hero', 'meta_title', 'Aaranya | Premium Indian Fashion for Men & Women'))
@section('og_description', \App\Support\PageCms::value('homepage', 'hero', 'meta_description', 'Shop a premium fashion storefront with women, men, festive, trending, and best-selling edits.'))
@section('twitter_title', \App\Support\PageCms::value('homepage', 'hero', 'meta_title', 'Aaranya | Premium Indian Fashion for Men & Women'))
@section('twitter_description', \App\Support\PageCms::value('homepage', 'hero', 'meta_description', 'Premium Indian fashion storefront with women, men, festive, and new arrival edits.'))

@section('content')
@php
    $tHome = static fn (string $key) => __('storefront.home.' . $key);
    $hero = \App\Support\PageCms::section('homepage', 'hero');
    $couponOffers = \App\Models\CouponOffer::query()
        ->homepageSlider()
        ->orderedForDisplay()
        ->get();
    $trendingSection = \App\Support\PageCms::section('homepage', 'trending_now');
    $newArrivalsSection = \App\Support\PageCms::section('homepage', 'new_arrivals');
    $bestSellersSection = \App\Support\PageCms::section('homepage', 'best_sellers');
    $offersSection = \App\Support\PageCms::section('homepage', 'offers');
    $festiveSection = \App\Support\PageCms::section('homepage', 'festive_collection');
    $whyShopSection = \App\Support\PageCms::section('homepage', 'why_shop');
    $newsletter = \App\Support\PageCms::section('homepage', 'newsletter');

    $homepageProducts = static fn (string $sectionKey, int $limit = 4) => \App\Models\Product::query()
        ->with(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
        ->withApprovedReviewStats()
        ->active()
        ->forHomepageSection($sectionKey)
        ->homepageOrdered()
        ->take($limit)
        ->get();

    $trendingProducts = $homepageProducts('trending_now');
    $newArrivalProducts = $homepageProducts('new_arrivals');
    $bestSellerProducts = $homepageProducts('best_sellers');
    $offerProducts = $homepageProducts('offers');
    $festiveProducts = $homepageProducts('festive_collection');
    $perks = \App\Support\PageCms::items('homepage', 'why_shop');
    $cmsImage = static fn ($value) => \App\Support\PageCms::imageUrl($value);
    $heroTitle = ($hero['title'] ?? null) === 'Premium Indian fashion, styled for every celebration.'
        ? 'Premium Indian Fashion for Every Occasion'
        : ($hero['title'] ?? 'Premium Indian Fashion for Every Occasion');
    $heroDescription = ($hero['short_description'] ?? null) === 'Explore women and men collections, festive edits, best sellers, and new arrivals in a storefront designed to feel polished, modern, and product-first.'
        ? 'Shop women, men, festive styles, best sellers, and fresh arrivals from one polished catalog.'
        : ($hero['short_description'] ?? 'Shop women, men, festive styles, best sellers, and fresh arrivals from one polished catalog.');
    $heroCtas = data_get($hero, 'extra_data.ctas');
    $heroCtas = is_array($heroCtas) && $heroCtas !== []
        ? $heroCtas
        : [
            ['label' => $tHome('shop_women'), 'link' => route('categories.show', 'women')],
            ['label' => $tHome('shop_men'), 'link' => route('categories.show', 'men')],
            ['label' => $tHome('view_offers'), 'link' => route('categories.show', 'offers')],
        ];
    $heroCards = array_slice(data_get($hero, 'extra_data.image_cards', []), 0, 3);
    $heroTrustLine = data_get($hero, 'extra_data.trust_line', 'Easy returns • Secure checkout • Fast delivery');
@endphp

@if ($couponOffers->isNotEmpty())
<section class="container py-2 py-lg-3">
    <div
        id="homepageCouponOffers"
        class="carousel slide coupon-offer-carousel"
        data-bs-ride="carousel"
        data-bs-interval="4000"
        data-bs-pause="hover"
        data-bs-touch="true"
    >
        @if ($couponOffers->count() > 1)
            <div class="carousel-indicators coupon-offer-indicators">
                @foreach ($couponOffers as $offer)
                    <button
                        type="button"
                        data-bs-target="#homepageCouponOffers"
                        data-bs-slide-to="{{ $loop->index }}"
                        class="{{ $loop->first ? 'active' : '' }}"
                        aria-current="{{ $loop->first ? 'true' : 'false' }}"
                        aria-label="Offer {{ $loop->iteration }}"
                    ></button>
                @endforeach
            </div>
        @endif

        <div class="carousel-inner">
            @foreach ($couponOffers as $offer)
                <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                    <article class="coupon-offer-strip">
                        <div class="coupon-offer-strip-body">
                            <div class="coupon-offer-strip-copy">
                                <h2 class="coupon-offer-discount-heading">{{ $offer->discount_text }}</h2>
                                @if ($offer->subtitle)
                                    <p class="coupon-offer-copy">{{ $offer->subtitle }}</p>
                                @endif
                                <span class="coupon-offer-kicker">{{ $offer->title }}</span>
                            </div>

                            <div class="coupon-offer-ticket">
                                <span class="coupon-offer-ticket-label">Coupon code</span>
                                <span class="coupon-offer-code">{{ $offer->coupon_code }}</span>
                            </div>

                            <div class="coupon-offer-strip-visual">
                                <div class="coupon-offer-percent-mark" aria-hidden="true">%</div>
                                <div class="coupon-offer-note">T&amp;C apply</div>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        @if ($couponOffers->count() > 1)
            <button class="carousel-control-prev coupon-offer-control" type="button" data-bs-target="#homepageCouponOffers" data-bs-slide="prev" aria-label="Previous offer">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next coupon-offer-control" type="button" data-bs-target="#homepageCouponOffers" data-bs-slide="next" aria-label="Next offer">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
        @endif
    </div>
</section>
@endif

<section class="container py-2 py-lg-3">
    <div class="hero-shell hero-shopping-shell p-3 p-lg-4">
        <div class="row align-items-center g-3 g-lg-4">
            <div class="col-lg-5 hero-copy hero-shopping-copy">
                <span class="pill mb-3 bg-white text-dark" data-cms-path="homepage.hero.badge_text">{{ $hero['badge_text'] ?? __('storefront.home.new_season') }}</span>
                <h1 class="display-4 fw-bold mb-3" data-cms-path="homepage.hero.title">
                    {{ $heroTitle }}
                </h1>
                <p class="lead mb-3" data-cms-path="homepage.hero.short_description">
                    {{ $heroDescription }}
                </p>
                <div class="hero-cta-row" data-cms-list="homepage.hero.extra_data.ctas" data-cms-list-type="hero-ctas">
                    @foreach ($heroCtas as $cta)
                        <a class="btn {{ $loop->first ? 'btn-light' : 'btn-ghost' }} px-3 px-xl-4" href="{{ $cta['link'] ?? '#' }}">
                            {{ $cta['label'] ?? __('storefront.home.shop_now') }}
                        </a>
                    @endforeach
                </div>
                <p class="hero-trust-line mb-0 mt-2" data-cms-path="homepage.hero.extra_data.trust_line">{{ $heroTrustLine }}</p>
            </div>
            <div class="col-lg-7 hero-shopping-visual-col">
                <div class="hero-shopping-grid" data-cms-list="homepage.hero.extra_data.image_cards" data-cms-list-type="hero-image-cards">
                    @foreach ($heroCards as $card)
                        <a class="hero-shopping-card" href="{{ $card['link'] ?? '#' }}" aria-label="{{ $card['label'] ?? $card['title'] ?? 'Shop collection' }}">
                            <img
                                src="{{ $cmsImage($card['image'] ?? null) }}"
                                alt="{{ $card['alt'] ?? $card['title'] ?? 'Aaranya collection' }}"
                                loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                data-cms-path="homepage.hero.extra_data.image_cards.{{ $loop->index }}.image"
                            >
                            <span class="hero-card-label">{{ $card['label'] ?? __('storefront.home.shop') }}</span>
                            <strong>{{ $card['title'] ?? __('storefront.home.explore_collection') }}</strong>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-4" id="trending">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ __('storefront.home.trending_now') }}</span>
            <h2 class="section-title mb-0" data-cms-path="homepage.trending_now.title">{{ $trendingSection['title'] ?? __('storefront.home.trending_now') }}</h2>
        </div>
    </div>
    <div class="row g-3 g-lg-4">
        @forelse ($trendingProducts as $product)
            <div class="col-6 col-md-4 col-xl-3">
                @include('partials.product-card', ['product' => $product, 'sectionBadge' => 'Trending'])
            </div>
        @empty
            <div class="col-12">
                <div class="soft-card p-4 p-lg-5 text-center">
                    <span class="section-kicker d-block mb-2">{{ __('storefront.home.trending_now') }}</span>
                    <h3 class="h4 mb-2">{{ __('storefront.home.no_trending') }}</h3>
                    <p class="meta-note mb-0">{{ __('storefront.home.configure_products') }}</p>
                </div>
            </div>
        @endforelse
    </div>
</section>

<section class="container py-4" id="new-arrivals">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ __('storefront.home.new_arrivals') }}</span>
            <h2 class="section-title mb-0" data-cms-path="homepage.new_arrivals.title">{{ $newArrivalsSection['title'] ?? __('storefront.home.new_arrivals') }}</h2>
        </div>
    </div>
    <div class="row g-3 g-lg-4">
        @forelse ($newArrivalProducts as $product)
            <div class="col-6 col-md-4 col-xl-3">
                @include('partials.product-card', ['product' => $product, 'sectionBadge' => 'New'])
            </div>
        @empty
            <div class="col-12">
                <div class="soft-card p-4 p-lg-5 text-center">
                    <span class="section-kicker d-block mb-2">{{ __('storefront.home.new_arrivals') }}</span>
                    <h3 class="h4 mb-2">{{ __('storefront.home.no_new_arrivals') }}</h3>
                    <p class="meta-note mb-0">{{ __('storefront.home.configure_products') }}</p>
                </div>
            </div>
        @endforelse
    </div>
</section>

<section class="container py-4" id="best-sellers">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ __('storefront.home.best_sellers') }}</span>
            <h2 class="section-title mb-0" data-cms-path="homepage.best_sellers.title">{{ $bestSellersSection['title'] ?? __('storefront.home.best_sellers') }}</h2>
        </div>
    </div>
    <div class="row g-3 g-lg-4">
        @forelse ($bestSellerProducts as $product)
            <div class="col-6 col-md-4 col-xl-3">
                @include('partials.product-card', ['product' => $product, 'sectionBadge' => 'Best Seller'])
            </div>
        @empty
            <div class="col-12">
                <div class="soft-card p-4 p-lg-5 text-center">
                    <span class="section-kicker d-block mb-2">{{ __('storefront.home.best_sellers') }}</span>
                    <h3 class="h4 mb-2">{{ __('storefront.home.no_best_sellers') }}</h3>
                    <p class="meta-note mb-0">{{ __('storefront.home.configure_products') }}</p>
                </div>
            </div>
        @endforelse
    </div>
</section>

<section class="container py-4" id="offers">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ __('storefront.home.offers') }}</span>
            <h2 class="section-title mb-0" data-cms-path="homepage.offers.title">{{ $offersSection['title'] ?? __('storefront.home.offers') }}</h2>
        </div>
    </div>
    <div class="row g-3 g-lg-4">
        @forelse ($offerProducts as $product)
            <div class="col-6 col-md-4 col-xl-3">
                @include('partials.product-card', ['product' => $product, 'sectionBadge' => 'Offer'])
            </div>
        @empty
            <div class="col-12">
                <div class="soft-card p-4 p-lg-5 text-center">
                    <span class="section-kicker d-block mb-2">{{ __('storefront.home.offers') }}</span>
                    <h3 class="h4 mb-2">{{ __('storefront.home.no_offers') }}</h3>
                    <p class="meta-note mb-0">{{ __('storefront.home.configure_products') }}</p>
                </div>
            </div>
        @endforelse
    </div>
</section>

<section class="container py-4" id="festive">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">Festive and seasonal</span>
            <h2 class="section-title mb-0" data-cms-path="homepage.festive_collection.title">{{ $festiveSection['title'] ?? 'Curated edits for weddings, pujas, getaways, and in-between days' }}</h2>
        </div>
    </div>
    <p class="meta-note mb-4" data-cms-path="homepage.festive_collection.short_description">
        {{ $festiveSection['short_description'] ?? 'Build a wardrobe around moments that matter. This collection keeps the homepage seasonal without losing the product focus.' }}
    </p>
    <div class="row g-3 g-lg-4">
        @forelse ($festiveProducts as $product)
            <div class="col-6 col-md-4 col-xl-3">
                @include('partials.product-card', ['product' => $product, 'sectionBadge' => 'Festive'])
            </div>
        @empty
            <div class="col-12">
                <div class="soft-card p-4 p-lg-5 text-center">
                    <span class="section-kicker d-block mb-2">Festive and seasonal</span>
                    <h3 class="h4 mb-2">No festive products configured yet</h3>
                    <p class="meta-note mb-0">Use the product flags in Admin &gt; Products to surface styles here.</p>
                </div>
            </div>
        @endforelse
    </div>
</section>

<section class="container py-4 py-lg-5">
    <div class="why-card">
        <span class="section-kicker">Why shop with us</span>
        <h2 class="section-title mb-3" data-cms-path="homepage.why_shop.title">{{ $whyShopSection['title'] ?? 'A premium storefront built to feel easy and aspirational' }}</h2>
        <p class="meta-note mb-4" data-cms-path="homepage.why_shop.short_description">
            {{ $whyShopSection['short_description'] ?? 'The experience is designed around discovery, clarity, and strong visuals, with fast paths to the most important collections.' }}
        </p>
        <div class="d-grid gap-3" data-cms-list="homepage.why_shop.extra_data.items" data-cms-list-type="perks">
            @foreach ($perks as $perk)
                <div class="d-flex align-items-start gap-3">
                    <span class="pill flex-shrink-0">01</span>
                    <p class="mb-0">{{ $perk }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="container py-4" id="newsletter">
    <div class="newsletter-card p-4 p-lg-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <span class="section-kicker text-white-50">Newsletter</span>
                <h2 class="section-title text-white mb-3" data-cms-path="homepage.newsletter.title">{{ $newsletter['title'] }}</h2>
                <p class="mb-0 text-white-75" data-cms-path="homepage.newsletter.short_description">
                    {{ $newsletter['short_description'] }}
                </p>
            </div>
            <div class="col-lg-6">
                @if (session('newsletter_success'))
                    <div class="alert alert-success rounded-4 border-0 mb-3" role="status">
                        {{ session('newsletter_success') }}
                    </div>
                @endif

                <form class="row g-2" method="POST" action="{{ route('newsletter.store') }}">
                    @csrf
                    <div class="col-md-8">
                        <label class="visually-hidden" for="newsletter-email">Email address</label>
                        <input
                            type="email"
                            id="newsletter-email"
                            name="email"
                            class="form-control @error('email', 'newsletter') is-invalid @enderror"
                            value="{{ old('email') }}"
                            placeholder="Enter your email address"
                            required
                        >
                        @error('email', 'newsletter')
                            <div class="invalid-feedback d-block text-white mt-2">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-brand w-100" data-cms-path="homepage.newsletter.button_text">{{ $newsletter['button_text'] ?? 'Subscribe' }}</button>
                    </div>
                </form>
                <p class="small text-white-50 mt-3 mb-0">{{ data_get($newsletter, 'extra_data.help_text', 'No spam. Only useful fashion updates and exclusive previews.') }}</p>
            </div>
        </div>
    </div>
</section>
@endsection

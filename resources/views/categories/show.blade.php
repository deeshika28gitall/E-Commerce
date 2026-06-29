@extends('layouts.app')

@php
    $cmsPageKey = in_array($category->slug, ['women', 'men', 'new-arrivals', 'offers'], true) ? $category->slug : null;
    $cmsHero = $cmsPageKey ? \App\Support\PageCms::section($cmsPageKey, 'hero') : [];
    $cmsIntro = $cmsPageKey ? \App\Support\PageCms::section($cmsPageKey, 'category_intro') : [];
    $cmsListing = $cmsPageKey ? \App\Support\PageCms::section($cmsPageKey, 'listing_heading') : [];
    $cmsEmpty = $cmsPageKey ? \App\Support\PageCms::section($cmsPageKey, 'empty_state') : [];
    $cmsSeo = $cmsPageKey ? \App\Support\PageCms::section($cmsPageKey, 'seo') : [];
    $cmsImage = static fn ($value) => \App\Support\PageCms::imageUrl($value);
@endphp

@section('cms_page_key', $cmsPageKey ?: '')
@section('cms_page_updated_at', $cmsPageKey ? \App\Support\PageCms::liveUpdatedAt($cmsPageKey) : '')
@section('page_title', $cmsSeo['meta_title'] ?? ($category->name . ' | Aaranya Fashion'))
@section('meta_description', $cmsSeo['meta_description'] ?? ($category->description ?: 'Shop ' . $category->name . ' fashion at Aaranya.'))
@section('meta_keywords', $cmsSeo['meta_keywords'] ?? 'Indian fashion, women fashion, men fashion, ethnic wear, festive wear')
@section('og_title', $cmsSeo['meta_title'] ?? ($category->name . ' | Aaranya Fashion'))
@section('og_description', $cmsSeo['meta_description'] ?? ($category->description ?: 'Explore premium Indian fashion in the ' . $category->name . ' category.'))

@section('content')
@php
    $tCategory = static fn (string $key) => __('storefront.category.' . $key);
    $categoryListingUrl = $category->slug === 'offers' ? route('offers.index') : route('categories.show', $category->slug);
@endphp
<section class="container py-4 py-lg-5">
    <div class="category-hero">
        <img src="{{ $cmsImage($cmsHero['image_url'] ?? null) ?? $cmsImage($cmsHero['background_image_url'] ?? null) ?? $cmsImage($category->hero_image) }}" alt="{{ $category->name }} category hero image" class="category-hero-image" data-cms-path="{{ $cmsPageKey }}.hero.image_url">
        <div class="category-hero-overlay"></div>
        <div class="category-hero-content">
            <span class="pill mb-3">{{ $cmsHero['title'] ?? $category->name }} collection</span>
            <h1 class="display-4 fw-bold mb-3" data-cms-path="{{ $cmsPageKey }}.hero.title">{{ $cmsHero['title'] ?? ($category->name . ' Fashion') }}</h1>
            <p class="lead mb-4" data-cms-path="{{ $cmsPageKey }}.hero.short_description">{{ $cmsHero['short_description'] ?? $category->description }}</p>
            <div class="d-flex flex-wrap gap-2">
                <span class="pill bg-white text-dark">{{ $products->total() }} {{ $tCategory('matching_styles') }}</span>
                <span class="pill bg-white text-dark">{{ $tCategory('curated_indian_fashion') }}</span>
                <span class="pill bg-white text-dark">{{ $tCategory('premium_storefront_edit') }}</span>
            </div>
        </div>
    </div>
</section>

<section class="container py-4">
    <div class="catalog-layout">
        <aside class="catalog-sidebar d-none d-lg-block">
            @include('partials.catalog-filters', [
                'action' => $categoryListingUrl,
                'clearUrl' => $categoryListingUrl,
                'categories' => $categories,
                'filters' => $filters,
                'currentCategory' => $category,
                'idSuffix' => 'category-sidebar',
            ])
        </aside>

        <div class="catalog-main">
            <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
                <div>
                    <span class="section-kicker">{{ $tCategory('browse_collection') }}</span>
                    <h2 class="section-title mb-0" data-cms-path="{{ $cmsPageKey }}.listing_heading.title">{{ $cmsListing['title'] ?? ($category->name . ' picks') }}</h2>
                </div>
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                    <button class="btn btn-outline-dark rounded-pill d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#categoryFilterDrawer" aria-controls="categoryFilterDrawer">
                        {{ $tCategory('filter_and_sort') }}
                    </button>
                    <p class="meta-note mb-0">
                        {{ $tCategory('showing') }} {{ $products->firstItem() ?? 0 }}-{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products
                    </p>
                </div>
            </div>

            @if (($selectedCoupon ?? null) && $category->slug === 'offers')
                <div class="soft-card p-3 p-lg-4 mb-4 border {{ ($selectedCouponCode ?? '') === request('coupon') ? 'border-brand-subtle' : '' }}">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div>
                            <span class="section-kicker">Selected coupon</span>
                            <h3 class="h4 mb-1">{{ $selectedCoupon->normalizedCode() }} — {{ $selectedCoupon->discount_text }}</h3>
                            @if ($selectedCoupon->subtitle)
                                <p class="meta-note mb-0">{{ $selectedCoupon->subtitle }}</p>
                            @endif
                        </div>
                        <a class="btn btn-brand rounded-pill px-4" href="#products">Shop Now</a>
                    </div>
                </div>
            @endif

            <div class="row g-3 g-lg-4" id="products">
                @forelse ($products as $product)
                    <div class="col-6 col-md-4 col-xl-3">
                        @include('partials.product-card', ['product' => $product])
                    </div>
                @empty
                    <div class="col-12">
                        <div class="empty-state-card text-center">
                            <span class="section-kicker">{{ $tCategory('no_matches') }}</span>
                            <h2 class="h1 display-font mb-3" data-cms-path="{{ $cmsPageKey }}.empty_state.title">{{ $cmsEmpty['title'] ?? 'No products found for these filters' }}</h2>
                            <p class="meta-note mb-4" data-cms-path="{{ $cmsPageKey }}.empty_state.short_description">{{ $cmsEmpty['short_description'] ?? 'Try removing a price range, stock filter, or sale-only filter to see more styles.' }}</p>
                            <a class="btn btn-brand rounded-pill px-4" href="{{ $categoryListingUrl }}" data-cms-path="{{ $cmsPageKey }}.empty_state.button_text" data-cms-href="{{ $cmsPageKey }}.empty_state.button_link">{{ $cmsEmpty['button_text'] ?? $tCategory('clear_filters') }}</a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if ($products->hasPages())
                <div class="catalog-pagination mt-5">
                    {{ $products->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</section>

<div class="offcanvas offcanvas-start catalog-filter-drawer" tabindex="-1" id="categoryFilterDrawer" aria-labelledby="categoryFilterDrawerLabel">
    <div class="offcanvas-header">
        <div>
            <span class="section-kicker">Filters</span>
            <h2 class="h4 mb-0 display-font" id="categoryFilterDrawerLabel">Filter & Sort</h2>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        @include('partials.catalog-filters', [
            'action' => $categoryListingUrl,
            'clearUrl' => $categoryListingUrl,
            'categories' => $categories,
            'filters' => $filters,
            'currentCategory' => $category,
            'idSuffix' => 'category-drawer',
        ])
    </div>
</div>

@if ($relatedCategories->isNotEmpty())
<section class="container py-4">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ $tCategory('explore_more') }}</span>
                    <h2 class="section-title mb-0">{{ $tCategory('other_collections') }}</h2>
                </div>
    </div>
    <div class="row g-4">
        @foreach ($relatedCategories as $related)
            <div class="col-md-6 col-lg-3">
                <a href="{{ route('categories.show', $related->slug) }}" class="category-card d-block h-100">
                    <div class="ratio ratio-4x3">
                        <img src="{{ \App\Support\PageCms::imageUrl($related->hero_image) }}" alt="{{ $related->name }} category image">
                    </div>
                    <div class="category-overlay">
                        <span class="pill mb-2">{{ $related->products_count }} products</span>
                        <h3 class="h4 mb-0">{{ $related->name }}</h3>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endif
@endsection

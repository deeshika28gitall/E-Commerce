@extends('layouts.app')

@php
    $searchHero = \App\Support\PageCms::section('search', 'hero');
    $searchResults = \App\Support\PageCms::section('search', 'results_heading');
    $searchEmpty = \App\Support\PageCms::section('search', 'empty_search');
    $searchNoResults = \App\Support\PageCms::section('search', 'no_results');
    $searchSuggestions = \App\Support\PageCms::section('search', 'suggested_text');
    $searchSeo = \App\Support\PageCms::section('search', 'seo');
@endphp

@section('cms_page_key', 'search')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('search'))
@section('page_title', $queryText !== '' ? 'Search results for ' . $queryText . ' | Aaranya Fashion' : ($searchSeo['meta_title'] ?? 'Search | Aaranya Fashion'))
@section('meta_description', $searchSeo['meta_description'] ?? 'Search premium Indian fashion products, categories, and curated style descriptions at Aaranya.')
@section('meta_robots', 'noindex,follow')

@section('content')
<section class="container py-4 py-lg-5">
    <div class="search-hero soft-card p-4 p-lg-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="section-kicker">Search</span>
                <h1 class="display-5 fw-bold mb-3">
                    @if ($queryText !== '')
                        <span data-cms-path="search.results_heading.title">{{ $searchResults['title'] ?? 'Results for' }}</span> "{{ $queryText }}"
                    @else
                        <span data-cms-path="search.hero.title">{{ $searchHero['title'] ?? 'Find your next Aaranya style' }}</span>
                    @endif
                </h1>
                <p class="lead mb-0" data-cms-path="search.hero.short_description">
                    {{ $queryText !== '' ? ($searchResults['short_description'] ?? 'Use filters to narrow down the styles you want.') : ($searchHero['short_description'] ?? 'Search product names, category names, and short descriptions across the current catalog.') }}
                </p>
            </div>
            <div class="col-lg-5">
                <form action="{{ route('search.index') }}" method="GET" class="search-results-form">
                    <label class="form-label" for="search-page-query">Search products</label>
                    <div class="input-group">
                        <input class="form-control" id="search-page-query" type="search" name="q" value="{{ $queryText }}" placeholder="Try kurta, saree, linen">
                    <button class="btn btn-brand px-4" type="submit">Search</button>
                </div>
                @if ($queryText === '')
                    <p class="small text-muted mt-2 mb-0">{{ $searchSuggestions['short_description'] ?? 'Enter a search term to see product results.' }}</p>
                @endif
            </form>
            </div>
        </div>
    </div>
</section>

<section class="container py-4">
    <div class="{{ $queryText !== '' ? 'catalog-layout' : '' }}">
        @if ($queryText !== '')
            <aside class="catalog-sidebar d-none d-lg-block">
                @include('partials.catalog-filters', [
                    'action' => route('search.index'),
                    'clearUrl' => route('search.index', ['q' => $queryText]),
                    'categories' => $categories,
                    'filters' => $filters,
                    'includeSearch' => true,
                    'idSuffix' => 'search-sidebar',
                ])
            </aside>
        @endif

        <div class="catalog-main">
            <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
                <div>
                    <span class="section-kicker">Catalog results</span>
                    <h2 class="section-title mb-0">
                        @if ($queryText === '')
                            <span data-cms-path="search.results_heading.title">Start with a search term</span>
                        @elseif ($products->total() > 0)
                            <span data-cms-path="search.results_heading.title">{{ $products->total() }} styles found</span>
                        @else
                            <span data-cms-path="search.results_heading.title">No matching styles yet</span>
                        @endif
                    </h2>
                </div>
                @if ($queryText !== '')
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                        <button class="btn btn-outline-dark rounded-pill d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#searchFilterDrawer" aria-controls="searchFilterDrawer">
                            Filter & Sort
                        </button>
                        <p class="meta-note mb-0">
                            Showing {{ $products->firstItem() ?? 0 }}-{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products
                        </p>
                    </div>
                @endif
            </div>

            @if ($queryText === '')
                <div class="empty-state-card text-center">
                    <span class="section-kicker">Search required</span>
                    <h2 class="h1 display-font mb-3" data-cms-path="search.empty_search.title">{{ $searchEmpty['title'] ?? 'Tell us what you are looking for' }}</h2>
                    <p class="meta-note mb-0" data-cms-path="search.empty_search.short_description">{{ $searchEmpty['short_description'] ?? 'Use the search bar above or the navbar search to find products by name, category, or description.' }}</p>
                </div>
            @else
                <div class="row g-3 g-lg-4">
                    @forelse ($products as $product)
                        <div class="col-6 col-md-4 col-xl-3">
                            @include('partials.product-card', ['product' => $product])
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="empty-state-card text-center">
                                <span class="section-kicker">No results</span>
                                <h2 class="h1 display-font mb-3"><span data-cms-path="search.no_results.title">{{ $searchNoResults['title'] ?? 'No products found' }}</span> for "{{ $queryText }}"</h2>
                                <p class="meta-note mb-4" data-cms-path="search.no_results.short_description">{{ $searchNoResults['short_description'] ?? 'Try a broader search like kurta, saree, linen, women, men, or clear active filters.' }}</p>
                                <a class="btn btn-brand rounded-pill px-4" href="{{ route('search.index') }}" data-cms-path="search.no_results.button_text" data-cms-href="search.no_results.button_link">{{ $searchNoResults['button_text'] ?? 'Start a new search' }}</a>
                            </div>
                        </div>
                    @endforelse
                </div>

                @if ($products->hasPages())
                    <div class="catalog-pagination mt-5">
                        {{ $products->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>

@if ($queryText !== '')
<div class="offcanvas offcanvas-start catalog-filter-drawer" tabindex="-1" id="searchFilterDrawer" aria-labelledby="searchFilterDrawerLabel">
    <div class="offcanvas-header">
        <div>
            <span class="section-kicker">Filters</span>
            <h2 class="h4 mb-0 display-font" id="searchFilterDrawerLabel">Filter & Sort</h2>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        @include('partials.catalog-filters', [
            'action' => route('search.index'),
            'clearUrl' => route('search.index', ['q' => $queryText]),
            'categories' => $categories,
            'filters' => $filters,
            'includeSearch' => true,
            'idSuffix' => 'search-drawer',
        ])
    </div>
</div>
@endif
@endsection

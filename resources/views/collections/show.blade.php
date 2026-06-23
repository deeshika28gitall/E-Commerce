@extends('layouts.app')

@php
    $genderLabel = $gender === 'women' ? 'Women' : 'Men';
    $pageTitle = $collectionLabel . ' for ' . $genderLabel . ' | Aaranya Fashion';
    $sortOptions = [
        'newest' => 'Newest first',
        'price_low_high' => 'Price: Low to High',
        'price_high_low' => 'Price: High to Low',
        'name_az' => 'Name: A-Z',
        'sale_first' => 'Sale first',
    ];
    $breadcrumbUrl = route('home');
    $genderUrl = route('categories.show', $gender);
@endphp

@section('page_title', $pageTitle)
@section('meta_description', 'Shop ' . $collectionLabel . ' for ' . $genderLabel . ' at Aaranya. Browse products, filter styles, and discover curated collections.')
@section('content')
<section class="container py-4 py-lg-5">
    <nav class="breadcrumb-bar mb-3" aria-label="Breadcrumb">
        <a href="{{ $breadcrumbUrl }}">Home</a>
        <span>›</span>
        <a href="{{ $genderUrl }}">{{ $genderLabel }}</a>
        <span>›</span>
        <span aria-current="page">{{ $collectionLabel }}</span>
    </nav>
</section>

<section class="container py-4">
    <div class="catalog-layout">
        <aside class="catalog-sidebar d-none d-lg-block">
            @include('partials.catalog-filters', [
                'action' => route('collections.show', ['gender' => $gender, 'collection' => $collectionSlug]),
                'clearUrl' => route('collections.show', ['gender' => $gender, 'collection' => $collectionSlug]),
                'categories' => $categories,
                'filters' => $filters,
                'currentCategory' => $genderCategory,
                'idSuffix' => 'collection-sidebar',
                'hideCategory' => true,
            ])
        </aside>

        <div class="catalog-main">
            <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
                <div>
                    <span class="section-kicker">{{ $genderLabel }} collections</span>
                    <h1 class="section-title mb-0">{{ $collectionLabel }}</h1>
                </div>
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                    <form class="collection-sort-form" action="{{ route('collections.show', ['gender' => $gender, 'collection' => $collectionSlug]) }}" method="GET">
                        @foreach (request()->except('sort', 'page') as $key => $value)
                            @if (is_array($value))
                                @foreach ($value as $nestedValue)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $nestedValue }}">
                                @endforeach
                            @elseif ($value !== null && $value !== '')
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <select class="form-select form-select-sm rounded-pill" name="sort" onchange="this.form.submit()">
                            @foreach ($sortOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                    <button class="btn btn-outline-dark rounded-pill d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#collectionFilterDrawer" aria-controls="collectionFilterDrawer">
                        Filter & Sort
                    </button>
                    <p class="meta-note mb-0">
                        {{ $products->total() }} products
                    </p>
                </div>
            </div>

            <div class="row g-3 g-lg-4">
                @forelse ($products as $product)
                    <div class="col-6 col-md-4 col-xl-3">
                        @include('partials.product-card', ['product' => $product])
                    </div>
                @empty
                    <div class="col-12">
                        <div class="empty-state-card text-center">
                            <span class="section-kicker">No matches</span>
                            <h2 class="h1 display-font mb-3">No products found for this collection</h2>
                            <p class="meta-note mb-4">Try a different collection, or use the filters to broaden the results.</p>
                            <a class="btn btn-brand rounded-pill px-4" href="{{ route('collections.show', ['gender' => $gender, 'collection' => $collectionSlug]) }}">Clear filters</a>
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

<div class="offcanvas offcanvas-start catalog-filter-drawer" tabindex="-1" id="collectionFilterDrawer" aria-labelledby="collectionFilterDrawerLabel">
    <div class="offcanvas-header">
        <div>
            <span class="section-kicker">Filters</span>
            <h2 class="h4 mb-0 display-font" id="collectionFilterDrawerLabel">Filter & Sort</h2>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        @include('partials.catalog-filters', [
            'action' => route('collections.show', ['gender' => $gender, 'collection' => $collectionSlug]),
            'clearUrl' => route('collections.show', ['gender' => $gender, 'collection' => $collectionSlug]),
            'categories' => $categories,
            'filters' => $filters,
            'currentCategory' => $genderCategory,
            'idSuffix' => 'collection-drawer',
            'hideCategory' => true,
        ])
    </div>
</div>

@if ($relatedCollections->isNotEmpty())
<section class="container py-4">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">More {{ strtolower($genderLabel) }} edits</span>
            <h2 class="section-title mb-0">Explore more collections</h2>
        </div>
    </div>
    <div class="row g-4">
        @foreach ($relatedCollections as $related)
            <div class="col-md-6 col-lg-3">
                <a href="{{ route('collections.show', ['gender' => $gender, 'collection' => $related['slug']]) }}" class="soft-card d-block h-100 p-4">
                    <span class="section-kicker d-block mb-2">Collection</span>
                    <h3 class="h4 mb-0">{{ $related['label'] }}</h3>
                    <p class="meta-note mb-0 mt-2">Explore this edit and find matching products.</p>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endif
@endsection

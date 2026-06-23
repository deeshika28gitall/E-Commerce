@php
    $filterAction = $action ?? url()->current();
    $filterMethod = $method ?? 'GET';
    $selectedCategory = $filters['category'] ?? ($currentCategory->slug ?? '');
    $idSuffix = $idSuffix ?? 'catalog';
    $sortOptions = [
        'newest' => __('storefront.category.newest_first'),
        'price_low_high' => __('storefront.category.price_low_high'),
        'price_high_low' => __('storefront.category.price_high_low'),
        'name_az' => __('storefront.category.name_az'),
        'sale_first' => __('storefront.category.sale_first'),
    ];
@endphp

<form class="filter-panel" action="{{ $filterAction }}" method="{{ $filterMethod }}">
    @if (! empty($includeSearch) && request()->filled('q'))
        <input type="hidden" name="q" value="{{ request('q') }}">
    @endif

    <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ __('storefront.category.refine') }}</span>
            <h2 class="h4 mb-0 display-font">{{ __('storefront.category.shop_smarter') }}</h2>
        </div>
    </div>

    @if (empty($hideCategory))
        <div class="filter-group">
            <label class="form-label" for="category-filter-{{ $idSuffix }}">{{ __('storefront.category.category') }}</label>
            <select class="form-select" id="category-filter-{{ $idSuffix }}" name="category">
                <option value="">{{ __('storefront.category.all_categories') }}</option>
                @foreach ($categories as $filterCategory)
                    <option value="{{ $filterCategory->slug }}" @selected($selectedCategory === $filterCategory->slug)>
                        {{ $filterCategory->name }} ({{ $filterCategory->products_count }})
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="filter-group">
        <label class="form-label">Price range</label>
        <div class="row g-2">
            <div class="col-6">
                <label class="visually-hidden" for="min-price-{{ $idSuffix }}">{{ __('storefront.category.min_price') }}</label>
                <input class="form-control" id="min-price-{{ $idSuffix }}" type="number" min="0" step="100" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="{{ __('storefront.category.min_price') }}">
            </div>
            <div class="col-6">
                <label class="visually-hidden" for="max-price-{{ $idSuffix }}">{{ __('storefront.category.max_price') }}</label>
                <input class="form-control" id="max-price-{{ $idSuffix }}" type="number" min="0" step="100" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="{{ __('storefront.category.max_price') }}">
            </div>
        </div>
    </div>

    <div class="filter-group">
        <div class="form-check filter-check">
            <input class="form-check-input" type="checkbox" value="1" id="stock-filter-{{ $idSuffix }}" name="stock" @checked(! empty($filters['stock']))>
            <label class="form-check-label" for="stock-filter-{{ $idSuffix }}">{{ __('storefront.category.in_stock_only') }}</label>
        </div>
        <div class="form-check filter-check">
            <input class="form-check-input" type="checkbox" value="1" id="sale-filter-{{ $idSuffix }}" name="sale" @checked(! empty($filters['sale']))>
            <label class="form-check-label" for="sale-filter-{{ $idSuffix }}">{{ __('storefront.category.on_sale_only') }}</label>
        </div>
    </div>

    <div class="filter-group">
        <label class="form-label" for="sort-products-{{ $idSuffix }}">{{ __('storefront.category.sort_by') }}</label>
        <select class="form-select" id="sort-products-{{ $idSuffix }}" name="sort">
            @foreach ($sortOptions as $value => $label)
                <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="d-grid gap-2">
        <button class="btn btn-brand" type="submit">{{ __('storefront.category.apply') }}</button>
        <a class="btn btn-outline-dark" href="{{ $clearUrl ?? $filterAction }}">{{ __('storefront.category.clear_filters') }}</a>
    </div>
</form>

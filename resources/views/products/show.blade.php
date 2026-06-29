@extends('layouts.app')

@php
    $resolveImage = static function ($value, $fallback = null): ?string {
        $resolved = \App\Models\Product::resolveImageUrl($value);

        return $resolved ?: $fallback;
    };

    $fallbackImage = 'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=1200&q=80';
    $mainImage = $product->resolved_main_image_url ?: $fallbackImage;
    $galleryImages = collect([$product->main_image, ...($product->gallery_images ?? [])])
        ->filter()
        ->map(fn ($image) => $resolveImage($image, $fallbackImage) ?? $fallbackImage)
        ->unique()
        ->values();

    if ($galleryImages->isEmpty()) {
        $galleryImages = collect([$fallbackImage]);
    }

    if (! $galleryImages->contains($mainImage)) {
        $galleryImages->prepend($mainImage);
    }

    $galleryImages = $galleryImages->unique()->values();
    $brandImage = $galleryImages->first() ?: $mainImage;
    $salePrice = (float) ($product->sale_price ?? $product->price);
    $originalPrice = (float) $product->price;
    $hasSale = $product->has_sale;
    $discount = $hasSale && $originalPrice > 0 ? (int) round((($originalPrice - $salePrice) / $originalPrice) * 100) : null;
    $stock = (int) ($product->stock_quantity ?? $product->stock);
    $categoryName = $primaryCategory?->name ?? $product->category?->name ?? 'Collection';
    $categorySlug = $primaryCategory?->slug ?? $product->category?->slug ?? 'women';
    $productDetailCms = $productDetailCms ?? [];
    $detailCms = $productDetailCms['detail'] ?? [];
    $brandCms = $productDetailCms['brand'] ?? [];
    $relatedCms = $productDetailCms['related_products'] ?? [];

    $detailHeading = data_get($detailCms, 'title', 'Product details');
    $detailIntro = data_get($detailCms, 'short_description', 'Carefully curated product information and premium shopping labels.');
    $stockLabel = data_get($detailCms, 'extra_data.stock_label', 'In stock');
    $buyNowLabel = data_get($detailCms, 'extra_data.buy_now_label', 'Buy now');
    $proceedLabel = data_get($detailCms, 'extra_data.proceed_label', 'Proceed to buy');
    $deliveryInfo = data_get($detailCms, 'extra_data.delivery_info', 'Premium packaging, fast dispatch, and order tracking on every shipment.');
    $returnInfo = data_get($detailCms, 'extra_data.return_info', 'Returns and exchanges follow the standard store policy shown at checkout.');
    $trustBadges = \App\Support\PageCms::items('product-detail', 'trust_badges', [
        'Secure payments',
        'Fast dispatch',
        'Easy returns',
    ]);
    $highlights = \App\Support\PageCms::items('product-detail', 'highlights', [
        ['label' => 'Material composition', 'value' => 'Premium woven fabric'],
        ['label' => 'Fit type', 'value' => 'Comfort fit'],
        ['label' => 'Sleeve type', 'value' => 'As shown'],
        ['label' => 'Collar style', 'value' => 'Round neck'],
        ['label' => 'Length', 'value' => 'Regular length'],
        ['label' => 'Country of origin', 'value' => 'India'],
    ]);
    $accordionSections = \App\Support\PageCms::items('product-detail', 'accordion_sections', [
        ['title' => 'Style', 'content' => 'Designed with a premium silhouette that balances polish and comfort. Pair it with statement accessories for occasion wear or keep it minimal for a refined everyday look.'],
        ['title' => 'Item details', 'content' => 'Fabric finish: soft and breathable. Cut: modern and easy to layer. Occasion: festive, casual, and dressy styling depending on how you accessorize.'],
        ['title' => 'Care instructions', 'content' => 'Gentle machine wash or dry clean as appropriate for the fabric. Wash with similar colours and dry in shade to preserve the finish.'],
        ['title' => 'Shipping & returns', 'content' => 'Orders are processed quickly. Delivery timing depends on location and stock availability. Returns and exchanges follow the standard store policy shown at checkout.'],
    ]);
    $brandTitle = data_get($brandCms, 'title', 'From the brand');
    $brandCopy = data_get($brandCms, 'short_description', 'A polished fashion edit designed for contemporary wardrobes, special moments, and everyday confidence.');
    $brandBadge = data_get($brandCms, 'badge_text', 'Top Brand');
    $brandPoints = \App\Support\PageCms::items('product-detail', 'brand', [
        'Premium fabric feel with an elevated finish',
        'Styled for modern occasions and everyday wear',
        'Easy to pair with accessories, footwear, and layers',
    ]);
    $aboutPoints = [
        'Premium fabric feel with an elevated finish',
        'Styled for modern occasions and everyday wear',
        'Easy to pair with accessories, footwear, and layers',
    ];
    $brandCmsImage = \App\Support\PageCms::imageUrl(data_get($brandCms, 'image_url'));
    $brandImage = $brandCmsImage ?: $brandImage;
    $relatedHeading = data_get($relatedCms, 'title', 'More from this collection');
    $relatedIntro = data_get($relatedCms, 'short_description', 'Suggested styles that complement the current product.');
    $addToCartLabel = data_get($detailCms, 'button_text', 'Add to cart');
    $reviewAverage = $averageRating ?? null;
    $reviewCount = (int) ($approvedReviewCount ?? 0);
    $isOutOfStock = $product->track_inventory && ! $product->allow_backorder && $stock < 1;
    $productVariants = collect($product->variants ?? [])->filter(fn ($variant) => $variant->isPurchasable() || (int) $variant->stock_quantity > 0)->values();
    $selectedVariant = $productVariants->first(fn ($variant) => $variant->isPurchasable())
        ?? $productVariants->first();
    $variantGroups = $productVariants
        ->groupBy('color_name')
        ->map(function ($variants, $colorName) use ($mainImage, $galleryImages) {
            $firstVariant = $variants->first();
            $variantMainImage = $variants
                ->map(fn ($variant) => $variant->resolved_main_image_url)
                ->filter()
                ->first() ?: $mainImage;
            $variantGalleryImages = $variants
                ->flatMap(fn ($variant) => $variant->resolved_gallery_image_urls)
                ->filter()
                ->unique()
                ->values();
            $colorGalleryImages = collect([$variantMainImage])
                ->merge($variantGalleryImages->isNotEmpty() ? $variantGalleryImages : $galleryImages)
                ->filter()
                ->unique()
                ->values();

            return [
                'color_name' => $colorName,
                'color_code' => $firstVariant?->color_code,
                'main_image' => $variantMainImage,
                'gallery_images' => $colorGalleryImages->all(),
                'sizes' => $variants->map(fn ($variant) => [
                    'id' => $variant->id,
                    'size_label' => $variant->size_label,
                    'stock_quantity' => (int) $variant->stock_quantity,
                    'is_purchasable' => $variant->isPurchasable(),
                    'allow_backorder' => (bool) $variant->allow_backorder,
                    'track_inventory' => (bool) $variant->track_inventory,
                    'is_active' => (bool) $variant->is_active,
                    'price_adjustment' => (float) ($variant->price_adjustment ?? 0),
                    'sku' => $variant->sku,
                ])->values(),
            ];
        })
        ->values();
    $selectedVariantPrice = $selectedVariant ? round((float) ($product->has_sale ? $product->sale_price : $product->price) + (float) ($selectedVariant->price_adjustment ?? 0), 2) : $salePrice;
    $selectedVariantOriginal = $selectedVariant ? round((float) $product->price + (float) ($selectedVariant->price_adjustment ?? 0), 2) : $originalPrice;
    $selectedVariantColor = $selectedVariant?->color_name ?? '';
    $selectedVariantColorCode = $selectedVariant?->color_code ?? '';
    $selectedVariantSize = $selectedVariant?->size_label ?? '';
    $selectedVariantId = $selectedVariant?->id;
    $isWishlisted = auth()->check() && in_array((int) $product->id, $wishlistProductIds ?? [], true);
@endphp

@section('cms_page_key', 'product-detail')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('product-detail'))
@section('page_title', $product->name . ' | Aaranya Fashion')
@section('meta_description', $product->short_description)
@section('meta_keywords', trim($product->name . ', ' . $categoryName . ', Aaranya Fashion', ', '))
@section('og_title', $product->name . ' | Aaranya Fashion')
@section('og_description', $product->short_description)
@section('twitter_title', $product->name . ' | Aaranya Fashion')
@section('twitter_description', $product->short_description)

@section('content')
@php
    $tProduct = static fn (string $key) => __('storefront.product.' . $key);
    $visibleReviews = $approvedReviews->take(5);
    $hiddenReviews = $approvedReviews->slice(5);
    $hasMoreReviews = $hiddenReviews->isNotEmpty();
@endphp
<section class="container py-3 py-lg-4">
    <div class="product-detail-layout" data-product-gallery>
        <aside class="product-gallery-thumbs" aria-label="Product image thumbnails">
            @foreach ($galleryImages as $image)
                <button
                    type="button"
                    class="product-gallery-thumb {{ $loop->first ? 'is-active' : '' }}"
                    data-product-gallery-thumb
                    data-preview-src="{{ $image }}"
                    aria-label="View image {{ $loop->iteration }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                >
                    <img
                        src="{{ $image }}"
                        alt="{{ $product->name }} thumbnail {{ $loop->iteration }}"
                        onerror="this.onerror=null;this.src='{{ $fallbackImage }}';"
                    >
                </button>
            @endforeach
        </aside>

        <div class="product-gallery-main soft-card">
            <div class="product-gallery-stage">
                <img
                    src="{{ $mainImage }}"
                    alt="{{ $product->name }} main image"
                    class="product-gallery-image"
                    data-product-main-image
                    data-default-preview="{{ $mainImage }}"
                    onerror="this.onerror=null;this.src='{{ $fallbackImage }}';"
                >
            </div>
        </div>

        <aside class="product-purchase-panel">
            <div class="product-buy-card soft-card p-4 p-lg-4">
                <nav aria-label="Breadcrumb" class="product-breadcrumb mb-3">
                    <a href="{{ route('home') }}">{{ $tProduct('home') }}</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('categories.show', $categorySlug) }}">{{ $categoryName }}</a>
                </nav>

                <span class="section-kicker">{{ $categoryName }}</span>
                <h1 class="display-5 fw-bold mb-3">{{ $product->name }}</h1>

                @if ($reviewAverage !== null && $reviewCount > 0)
                    @php $filledStars = (int) round($reviewAverage); @endphp
                    <div class="product-rating mb-3" aria-label="Average rating {{ number_format($reviewAverage, 1) }} out of 5 from {{ $reviewCount }} reviews">
                        <span class="product-rating-score">{{ number_format($reviewAverage, 1) }}</span>
                        <span class="product-rating-stars" aria-hidden="true">
                            @for ($i = 1; $i <= 5; $i++)
                                <span class="{{ $i <= $filledStars ? 'is-filled' : '' }}">★</span>
                            @endfor
                        </span>
                        <span class="product-rating-count">({{ $reviewCount }})</span>
                    </div>
                @else
                    <div class="product-rating mb-3" aria-label="No reviews yet">
                        <span class="product-rating-count">No reviews yet</span>
                    </div>
                @endif

                <div class="d-flex align-items-center gap-3 flex-wrap mb-3" data-product-price-wrap>
                    <span class="price product-detail-price" data-product-detail-price>₹{{ number_format($selectedVariantPrice, 0) }}</span>
                    @if ($hasSale)
                        <span class="strike fs-5" data-product-detail-original-price>₹{{ number_format($selectedVariantOriginal, 0) }}</span>
                    @endif
                    @if ($discount)
                        <span class="discount-pill" data-product-detail-discount>-{{ $discount }}%</span>
                    @endif
                    <span class="pill product-stock-pill {{ $selectedVariant?->isPurchasable() ? 'is-in-stock' : 'is-out-stock' }}" data-product-detail-stock>
                        {{ $selectedVariant?->isPurchasable() ? $stockLabel : $tProduct('out_of_stock') }}
                    </span>
                </div>

                <p class="lead mb-4" data-cms-path="product-detail.detail.short_description">{{ $product->short_description }}</p>

                <form class="product-detail-cart-form" action="{{ route('cart.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="variant_id" value="{{ $selectedVariantId }}" data-product-variant-id-input>
                    <input type="hidden" name="color_name" value="{{ $selectedVariantColor }}" data-product-color-name-input>
                    <input type="hidden" name="color_code" value="{{ $selectedVariantColorCode }}" data-product-color-code-input>
                    <input type="hidden" name="size_label" value="{{ $selectedVariantSize }}" data-product-size-label-input>
                    <input type="hidden" name="selected_image" value="{{ $mainImage }}" data-product-selected-image-input>

                    <div
                        class="product-variant-picker mb-4"
                        data-product-variant-picker
                        data-variant-groups='@json($variantGroups)'
                        data-selected-variant-id="{{ $selectedVariantId }}"
                        data-base-price="{{ $product->has_sale ? $product->sale_price : $product->price }}"
                        data-base-original-price="{{ $product->price }}"
                        data-has-sale="{{ $hasSale ? '1' : '0' }}"
                        data-stock-label="{{ $stockLabel }}"
                        data-out-of-stock-label="{{ $tProduct('out_of_stock') }}"
                    >
                        <div class="product-variant-grid">
                            <div class="product-variant-group mb-3">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <label class="form-label mb-0">{{ $tProduct('color') }}</label>
                                </div>
                                <div class="product-variant-options" data-product-color-options></div>
                                <span class="variant-selected-note">{{ $tProduct('selected') }}: <strong data-product-variant-color-status>{{ $selectedVariantColor ?: $tProduct('select_color') }}</strong></span>
                            </div>

                            <div class="product-variant-group">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <label class="form-label mb-0">{{ $tProduct('size') }}</label>
                                </div>
                                <div class="product-variant-options" data-product-size-options></div>
                                <span class="variant-selected-note">{{ $tProduct('selected') }}: <strong data-product-variant-size-status>{{ $selectedVariantSize ?: $tProduct('select_size') }}</strong></span>
                            </div>

                            <p class="meta-note mt-2 mb-0 variant-stock-note" data-product-variant-stock-note>
                                {{ $selectedVariant ? ($selectedVariant->track_inventory ? $tProduct('stock') . ': ' . (int) $selectedVariant->stock_quantity : $stockLabel) : $stockLabel }}
                            </p>
                        </div>
                    </div>

                    <div class="product-qty-row mb-4">
                        <label class="form-label mb-0" for="quantity-value">{{ $tProduct('quantity') }}</label>
                        <div class="product-qty-stepper" data-product-qty-stepper data-product-qty-max="{{ $selectedVariant && ($selectedVariant->allow_backorder || ! $selectedVariant->track_inventory) ? 999 : ($selectedVariant ? (int) $selectedVariant->stock_quantity : 1) }}">
                            <button
                                type="button"
                                class="product-qty-btn"
                                data-product-qty-decrease
                                aria-label="{{ $tProduct('quantity') }}"
                                @disabled(! $selectedVariant?->isPurchasable())
                            >
                                −
                            </button>
                            <input
                                id="quantity-value"
                                class="product-qty-display"
                                type="text"
                                value="1"
                                data-product-qty-display
                                aria-label="{{ $tProduct('quantity') }}"
                                readonly
                            >
                            <input
                                id="quantity"
                                name="quantity"
                                type="hidden"
                                value="1"
                                data-product-qty-input
                            >
                            <button
                                type="button"
                                class="product-qty-btn"
                                data-product-qty-increase
                                aria-label="{{ $tProduct('quantity') }}"
                                @disabled(! $selectedVariant?->isPurchasable())
                            >
                                +
                            </button>
                        </div>
                    </div>

                    <div class="product-action-stack d-grid gap-2">
                        <button class="btn btn-brand btn-lg" type="submit" @disabled(! $selectedVariant?->isPurchasable()) data-product-add-to-cart data-cms-path="product-detail.detail.button_text">
                            {{ ! $selectedVariant?->isPurchasable() ? $tProduct('out_of_stock') : $addToCartLabel }}
                        </button>
                        <button
                            class="btn btn-outline-dark btn-lg"
                            type="submit"
                            formaction="{{ route('cart.buy-now') }}"
                            @disabled(! $selectedVariant?->isPurchasable())
                            data-product-buy-now
                            data-cms-path="product-detail.detail.extra_data.buy_now_label"
                        >
                            {{ ! $selectedVariant?->isPurchasable() ? $tProduct('out_of_stock') : $buyNowLabel }}
                        </button>
                        @auth
                            <button
                                class="btn product-detail-wishlist-btn {{ $isWishlisted ? 'is-active' : '' }}"
                                type="submit"
                                form="product-detail-wishlist-form"
                            >
                                <span aria-hidden="true">{{ $isWishlisted ? '♥' : '♡' }}</span>
                                {{ $isWishlisted ? 'Wishlisted' : 'Wishlist' }}
                            </button>
                        @else
                            <button class="btn product-detail-wishlist-btn" type="button" data-bs-toggle="modal" data-bs-target="#authModal">
                                <span aria-hidden="true">♡</span>
                                Wishlist
                            </button>
                        @endauth
                    </div>
                </form>

                @auth
                    <form id="product-detail-wishlist-form" action="{{ route('wishlist.toggle') }}" method="POST">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" value="{{ $selectedVariantId }}" data-product-wishlist-variant-id-input>
                        <input type="hidden" name="return_url" value="{{ url()->current() }}">
                    </form>
                @endauth

                <div class="product-trust-card mt-4">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <span class="trust-icon">✓</span>
                        <div>
                            <strong class="d-block">{{ $tProduct('delivery_info') }}</strong>
                            <p class="mb-0 meta-note" data-cms-path="product-detail.detail.extra_data.delivery_info">{{ $deliveryInfo }}</p>
                        </div>
                    </div>
                    <div class="product-trust-lines">
                        @foreach ($trustBadges as $point)
                            <div class="product-trust-line">
                                <span class="trust-icon trust-icon-soft">✓</span>
                                <span class="product-trust-line-text">{{ $point }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="product-trust-line product-return-line mt-3">
                        <span class="trust-icon trust-icon-soft">↩</span>
                        <span><strong>{{ $tProduct('return_info') }}:</strong> <span data-cms-path="product-detail.detail.extra_data.return_info">{{ $returnInfo }}</span></span>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</section>

<section class="container py-4 py-lg-5">
    <div class="row g-3 align-items-start">
        <div class="col-lg-8">
            <article class="product-detail-section soft-card p-4 p-lg-5 mb-4">
                <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
                    <div>
                        <span class="section-kicker">{{ $tProduct('details') }}</span>
                        <h2 class="section-title mb-0" data-cms-path="product-detail.detail.title">{{ $detailHeading }}</h2>
                        <p class="meta-note mb-0 mt-2" data-cms-path="product-detail.detail.short_description">{{ $detailIntro }}</p>
                    </div>
                </div>

                <div class="product-highlights-grid" data-cms-list="product-detail.highlights.extra_data.items" data-cms-list-type="pdp-highlights">
                    @foreach ($highlights as $highlight)
                        <div class="product-highlight-row">
                            <span class="product-highlight-label">{{ $highlight['label'] }}</span>
                            <span class="product-highlight-value">{{ $highlight['value'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="product-details-copy mt-4">
                    <h3 class="h4 mb-3">{{ $tProduct('about_this_item') }}</h3>
                    <ul class="product-bullet-list mb-4">
                        @foreach ($aboutPoints as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                    <p class="meta-note mb-0">{{ $product->long_description }}</p>
                </div>
            </article>

            <div class="product-accordion-stack" data-cms-list="product-detail.accordion_sections.extra_data.items" data-cms-list-type="pdp-accordions">
                @foreach ($accordionSections as $key => $section)
                    @php
                        $accordionKey = is_string($key) ? $key : 'section-' . $loop->index;
                        $accordionTitle = is_array($section) ? data_get($section, 'title', 'Section ' . ($loop->iteration)) : (string) $section;
                        $accordionContent = is_array($section) ? data_get($section, 'content', '') : (string) $section;
                    @endphp
                    <article class="product-accordion-card soft-card mb-3">
                        <button
                            class="product-accordion-toggle"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#product-accordion-{{ $accordionKey }}"
                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                            aria-controls="product-accordion-{{ $accordionKey }}"
                        >
                            <span>{{ $accordionTitle }}</span>
                            <span class="product-accordion-chevron">⌄</span>
                        </button>
                        <div id="product-accordion-{{ $accordionKey }}" class="collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent=".product-accordion-stack">
                            <div class="product-accordion-body">
                                <p class="mb-0">{{ $accordionContent }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <div class="col-lg-4">
            <article class="brand-story-card soft-card overflow-hidden h-100">
                <div class="brand-story-media">
                    <img
                        src="{{ $brandImage }}"
                        alt="{{ $product->name }} from the brand"
                        class="w-100 h-100 object-fit-cover"
                        data-cms-src="product-detail.brand.image_url"
                        onerror="this.onerror=null;this.src='{{ $fallbackImage }}';"
                    >
                </div>
                <div class="p-4 p-lg-4">
                    <span class="section-kicker" data-cms-path="product-detail.brand.badge_text">{{ $brandBadge }}</span>
                    <h2 class="section-title mb-3" data-cms-path="product-detail.brand.title">{{ $brandTitle }}</h2>
                    <p class="meta-note mb-4" data-cms-path="product-detail.brand.short_description">{{ $brandCopy }}</p>
                    <ul class="product-brand-points" data-cms-list="product-detail.brand.extra_data.items" data-cms-list-type="pdp-perks">
                        @foreach ($brandPoints as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
            </article>
        </div>
    </div>
</section>

@if ($relatedProducts->isNotEmpty())
    <section class="container py-4 py-lg-5">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
            <div>
                <span class="section-kicker">{{ $tProduct('more_from_collection') }}</span>
                <h2 class="section-title mb-0" data-cms-path="product-detail.related_products.title">{{ $relatedHeading }}</h2>
                <p class="meta-note mb-0 mt-2" data-cms-path="product-detail.related_products.short_description">{{ $relatedIntro }}</p>
            </div>
        </div>
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 g-lg-4">
            @foreach ($relatedProducts as $related)
                <div class="col">
                    @include('partials.product-card', ['product' => $related])
                </div>
            @endforeach
        </div>
    </section>
@endif

<section class="container py-4 py-lg-5" id="product-reviews">
    <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ $tProduct('reviews') }}</span>
            <h2 class="section-title mb-0">{{ $tProduct('reviews') }} for this product</h2>
        </div>
        @if ($hasMoreReviews)
            <button type="button" class="btn btn-outline-dark rounded-pill px-4 review-view-all-btn" data-review-view-all>
                {{ $tProduct('view_all_reviews') }}
            </button>
        @endif
    </div>

    <div class="review-summary-bar soft-card mb-4">
        @if ($reviewCount > 0 && $reviewAverage !== null)
            <div class="review-summary-score">
                <span class="review-summary-value">{{ number_format($reviewAverage, 1) }}</span>
                <span class="review-summary-stars" aria-hidden="true">
                    @php $filledSummaryStars = (int) round($reviewAverage); @endphp
                    @for ($i = 1; $i <= 5; $i++)
                        <span class="{{ $i <= $filledSummaryStars ? 'is-filled' : '' }}">★</span>
                    @endfor
                </span>
            </div>
            <div class="review-summary-copy">
                <strong>{{ $reviewCount }} approved review{{ $reviewCount === 1 ? '' : 's' }}</strong>
                <span class="meta-note">Average rating from verified customer feedback.</span>
            </div>
        @else
            <div class="review-summary-score">
                <span class="review-summary-value">0.0</span>
                <span class="review-summary-stars" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        <span>★</span>
                    @endfor
                </span>
            </div>
            <div class="review-summary-copy">
                <strong>{{ $tProduct('no_reviews_yet') }}</strong>
                <span class="meta-note">Be the first to share feedback after trying this product.</span>
            </div>
        @endif
    </div>

    <div class="review-list">
        @forelse ($visibleReviews as $review)
            @include('products.partials.review-row', ['review' => $review, 'rowClass' => 'review-row'])
        @empty
            <div class="review-empty-state">
                <span class="section-kicker d-block mb-2">{{ $tProduct('reviews') }}</span>
                <h3 class="h4 mb-2">{{ $tProduct('no_reviews_yet') }}</h3>
                <p class="meta-note mb-0">Be the first to share feedback after trying this product.</p>
            </div>
        @endforelse
    </div>

    @if ($hasMoreReviews)
        <div class="review-list review-list--hidden mt-3" data-review-extra hidden>
            @foreach ($hiddenReviews as $review)
                @include('products.partials.review-row', ['review' => $review, 'rowClass' => 'review-row'])
            @endforeach
        </div>
    @endif

    <div class="soft-card p-4 p-lg-5 review-form-card mt-3">
        <span class="section-kicker">{{ $tProduct('reviews') }}</span>
        <h3 class="display-6 mb-3">{{ $tProduct('reviews') }}</h3>
        <p class="meta-note mb-4">Share your experience to help other shoppers discover the right fit, look, and feel.</p>

        @if (session('review_success'))
            <div class="alert alert-success alert-dismissible fade show review-success-alert" role="alert">
                {{ session('review_success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        <form class="row g-3" action="{{ route('products.reviews.store', $product) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="review-rating">{{ $tProduct('reviews') }}</label>
                    <select id="review-rating" name="rating" class="form-select @error('rating') is-invalid @enderror" required>
                        <option value="">{{ $tProduct('reviews') }}</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected((string) old('rating') === (string) $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
                        @endfor
                    </select>
                    @error('rating')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="review-name">{{ __('storefront.checkout.name') }}</label>
                    <input id="review-name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="review-email">{{ __('storefront.checkout.email') }}</label>
                    <input id="review-email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="review-phone">{{ __('storefront.checkout.phone') }}</label>
                    <input id="review-phone" name="phone" type="text" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required>
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="review-city">{{ __('storefront.checkout.city') }}</label>
                    <input id="review-city" name="city" type="text" class="form-control @error('city') is-invalid @enderror" value="{{ old('city') }}" required>
                    @error('city')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="review-message">{{ $tProduct('reviews') }}</label>
                    <textarea id="review-message" name="review_message" rows="4" class="form-control @error('review_message') is-invalid @enderror" required>{{ old('review_message') }}</textarea>
                    @error('review_message')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12">
                    <div class="review-media-picker" data-review-media-picker>
                        <div class="review-media-field">
                            <label class="form-label" for="review-media-images">Photos</label>
                            <input
                                id="review-media-images"
                                name="media_images[]"
                                type="file"
                                class="form-control @error('media_images') is-invalid @enderror @error('media_images.*') is-invalid @enderror"
                                accept="image/*"
                                capture="environment"
                                multiple
                                data-review-media-images-input
                            >
                            <p class="small text-secondary mt-2 mb-0">Upload up to 5 photos. Each image can be up to 3 MB.</p>
                            @error('media_images')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            @error('media_images.*')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="review-media-field mt-3">
                            <label class="form-label" for="review-media-video">Video</label>
                            <input
                                id="review-media-video"
                                name="media_video"
                                type="file"
                                class="form-control @error('media_video') is-invalid @enderror"
                                accept="video/*"
                                capture="environment"
                                data-review-media-video-input
                            >
                            <p class="small text-secondary mt-2 mb-0">Upload one video. Maximum size 20 MB.</p>
                            @error('media_video')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="review-media-preview-note mt-3" data-review-media-message>No media selected.</div>

                        <div class="review-media-preview-block mt-3" hidden>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <strong class="small text-uppercase">Selected photos</strong>
                                <span class="small text-secondary" data-review-media-images-count>0 selected</span>
                            </div>
                            <div class="review-media-preview-grid" data-review-media-images-preview></div>
                        </div>

                        <div class="review-media-preview-block mt-3" hidden>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <strong class="small text-uppercase">Selected video</strong>
                                <span class="small text-secondary" data-review-media-video-state>No video selected.</span>
                            </div>
                            <div class="review-media-preview-grid review-media-preview-grid--video" data-review-media-video-preview></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 d-flex flex-column align-items-start gap-1">
                    <button type="submit" class="btn btn-brand px-4 review-submit-button" @guest disabled aria-disabled="true" @endguest>
                        Submit review
                    </button>
                    @guest
                        <span class="review-submit-helper">Login required to submit a review.</span>
                    @else
                        <span class="small text-secondary">Your review will appear after approval.</span>
                    @endguest
                </div>
            </div>
        </form>
    </div>
</section>

<div class="modal fade review-media-modal" id="reviewMediaModal" tabindex="-1" aria-hidden="true" data-review-media-modal>
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" data-review-media-modal-title>Review media</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <img src="" alt="Review media preview" class="review-media-modal-image" data-review-media-modal-image hidden>
                <video class="review-media-modal-video" data-review-media-modal-video hidden controls playsinline preload="metadata"></video>
            </div>
        </div>
    </div>
</div>
@endsection

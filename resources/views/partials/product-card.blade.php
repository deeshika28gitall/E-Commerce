@php
    $normalizeMoney = static function ($value): float {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleanValue = str_replace([',', '₹', ' '], '', (string) $value);

        return is_numeric($cleanValue) ? (float) $cleanValue : 0.0;
    };

    $title = data_get($product, 'name', data_get($product, 'title', 'Product'));
    $slug = data_get($product, 'slug');
    $detailUrl = data_get($product, 'url') ?: ($slug ? route('products.show', $slug) : route('search.index', ['q' => $title]));
    $rawImage = data_get($product, 'main_image', data_get($product, 'image', data_get($product, 'hero_image')));
    $image = data_get($product, 'resolved_main_image_url') ?: \App\Models\Product::resolveImageUrl($rawImage);
    $sectionBadge = data_get($product, 'section_badge', $sectionBadge ?? null);
    $categoryLabels = collect(data_get($product, 'categories', []))
        ->map(function ($category) {
            if (is_array($category)) {
                return data_get($category, 'name');
            }

            return data_get($category, 'name', is_string($category) ? $category : null);
        })
        ->push(data_get($product, 'category.name', data_get($product, 'category')))
        ->filter()
        ->unique()
        ->values();
    $categoryPreview = $categoryLabels->take(2);
    $categoryOverflow = max($categoryLabels->count() - $categoryPreview->count(), 0);
    $badge = data_get($product, 'badge', data_get($product, 'badge_text'));
    $displayPrice = $normalizeMoney(data_get($product, 'sale_price', data_get($product, 'price', 0)));
    $originalPrice = $normalizeMoney(data_get($product, 'price', $displayPrice));
    $hasSale = (bool) data_get($product, 'has_sale', $originalPrice > $displayPrice);
    $discount = $hasSale && $originalPrice > 0
        ? (int) round((($originalPrice - $displayPrice) / $originalPrice) * 100)
        : null;
    $stock = (int) data_get($product, 'stock_quantity', data_get($product, 'stock', 1));
    $reviewCount = (int) data_get($product, 'approved_reviews_count', 0);
    $averageRating = data_get($product, 'approved_reviews_average_rating');
    $hasReviewRating = is_numeric($averageRating) && $reviewCount > 0;
    $rating = $hasReviewRating ? number_format((float) $averageRating, 1) : null;
    $fallbackLetter = strtoupper(mb_substr(trim($title), 0, 1));
    $topBadge = $sectionBadge ?: ($badge ?: ($discount ? $discount . '% off' : null));
    $isProductPurchasable = ! data_get($product, 'track_inventory', true)
        || data_get($product, 'allow_backorder', false)
        || $stock > 0;
    $isOutOfStock = ! $isProductPurchasable;
    $stockLabel = $isOutOfStock ? __('storefront.home.out_of_stock') : __('storefront.home.in_stock');
    $isWishlisted = auth()->check() && in_array((int) $product->id, $wishlistProductIds ?? [], true);
    $firstVariant = collect(data_get($product, 'variants', []))
        ->filter(fn ($variant) => method_exists($variant, 'isPurchasable') ? $variant->isPurchasable() : ((int) data_get($variant, 'is_active', true) && (! data_get($variant, 'track_inventory', true) || data_get($variant, 'allow_backorder', false) || (int) data_get($variant, 'stock_quantity', 0) > 0)))
        ->sortBy(fn ($variant) => [data_get($variant, 'sort_order', 0), data_get($variant, 'id', 0)])
        ->first();
    $fallbackVariant = $firstVariant ?: collect(data_get($product, 'variants', []))
        ->sortBy(fn ($variant) => [data_get($variant, 'sort_order', 0), data_get($variant, 'id', 0)])
        ->first();
    $cartVariantId = data_get($fallbackVariant, 'id');
@endphp

<article class="product-card catalog-product-card h-100">
    <a href="{{ $detailUrl }}" class="product-card-link" aria-label="View {{ $title }}">
        <div class="product-media catalog-product-media">
            @if ($topBadge)
                <span class="badge product-badge">{{ $topBadge }}</span>
            @endif
            <span class="badge stock-badge {{ ! $isOutOfStock ? 'in-stock' : 'out-stock' }}">{{ $stockLabel }}</span>
            @if ($image)
                <img
                    src="{{ $image }}"
                    alt="{{ $title }} product image"
                    onerror="this.closest('.product-media').classList.add('is-broken');this.remove();"
                >
            @endif
            <div class="product-image-fallback">
                <span>{{ $fallbackLetter ?: 'A' }}</span>
            </div>
        </div>
    </a>

    <div class="product-card-wishlist-layer">
        @auth
            <form action="{{ route('wishlist.toggle') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_id" value="{{ $cartVariantId }}">
                <input type="hidden" name="return_url" value="{{ url()->current() }}">
                <button class="product-card-wishlist-btn {{ $isWishlisted ? 'is-active' : '' }}" type="submit" aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}">
                    <span class="product-card-wishlist-heart" aria-hidden="true">{{ $isWishlisted ? '♥' : '♡' }}</span>
                    <span>{{ $isWishlisted ? 'Wishlisted' : 'Wishlist' }}</span>
                </button>
            </form>
        @else
            <button class="product-card-wishlist-btn" type="button" data-bs-toggle="modal" data-bs-target="#authModal" aria-label="Login to add to wishlist">
                <span class="product-card-wishlist-heart" aria-hidden="true">♡</span>
                <span>Wishlist</span>
            </button>
        @endauth
    </div>

    <div class="product-card-body">
        <h3 class="product-title mb-1">
            <a href="{{ $detailUrl }}" class="product-title-link product-card-title">{{ $title }}</a>
        </h3>

        @if ($categoryPreview->isNotEmpty())
            <div class="d-flex flex-wrap gap-1 mb-2">
                @foreach ($categoryPreview as $categoryLabel)
                    <span class="badge rounded-pill border text-uppercase fw-normal text-dark bg-white">{{ $categoryLabel }}</span>
                @endforeach
                @if ($categoryOverflow > 0)
                    <span class="badge rounded-pill border text-uppercase fw-normal text-dark bg-white">+{{ $categoryOverflow }}</span>
                @endif
            </div>
        @endif

        @if ($hasReviewRating)
            @php $filledStars = (int) round((float) $averageRating); @endphp
            <div class="product-rating mb-1" aria-label="Average rating {{ $rating }} out of 5 from {{ $reviewCount }} reviews">
                <span class="product-rating-score">{{ $rating }}</span>
                <span class="product-rating-stars" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        <span class="{{ $i <= $filledStars ? 'is-filled' : '' }}">★</span>
                    @endfor
                </span>
                <span class="product-rating-count">({{ $reviewCount }})</span>
            </div>
        @else
            <div class="product-rating mb-1" aria-label="No reviews yet">
                <span class="product-rating-count">No reviews yet</span>
            </div>
        @endif

        <div class="product-price-row mb-2">
            <span class="price">₹{{ number_format($displayPrice, 0) }}</span>
            @if ($originalPrice > $displayPrice)
                <span class="strike">₹{{ number_format($originalPrice, 0) }}</span>
            @endif
            @if ($discount)
                <span class="discount-pill">-{{ $discount }}%</span>
            @endif
        </div>

        <div class="product-card-actions">
            <form action="{{ route('cart.store') }}" method="POST" class="w-100">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_id" value="{{ $cartVariantId }}">
                <input type="hidden" name="quantity" value="1">
                <button class="btn btn-brand btn-sm rounded-pill px-3 w-100" type="submit" @disabled($isOutOfStock)>
                    {{ $isOutOfStock ? __('storefront.home.out_of_stock') : __('storefront.home.add_to_cart') }}
                </button>
            </form>
        </div>
    </div>
</article>

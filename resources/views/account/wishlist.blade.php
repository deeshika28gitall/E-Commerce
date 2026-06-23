@extends('layouts.app')

@section('page_title', 'My Wishlist | Aaranya Fashion')
@section('meta_description', 'View and manage your saved Aaranya wishlist products.')

@section('content')
<section class="container py-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">Account</span>
            <h1 class="section-title mb-0">My Wishlist</h1>
            <p class="meta-note mb-0 mt-2">Saved styles you can revisit, remove, or move to cart.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('account.profile') }}" class="btn btn-outline-dark rounded-pill px-4">Profile</a>
            <a href="{{ route('account.orders') }}" class="btn btn-outline-dark rounded-pill px-4">Orders</a>
        </div>
    </div>

    @if ($items->isNotEmpty())
        <div class="wishlist-grid">
            @foreach ($items as $item)
                @php
                    $product = $item->product;
                    $activeVariants = $product?->variants
                        ? $product->variants->filter(fn ($variant) => $variant->is_active && (int) $variant->stock_quantity > 0)->values()
                        : collect();
                    $selectedVariant = $item->variant && $item->variant->is_active && (int) $item->variant->stock_quantity > 0
                        ? $item->variant
                        : ($activeVariants->count() === 1 ? $activeVariants->first() : null);
                    $displayVariant = $selectedVariant ?: $item->variant ?: $activeVariants->first();
                    $image = $displayVariant?->resolved_main_image_url ?: $product?->resolved_main_image_url;
                    $price = $displayVariant ? $displayVariant->effective_price : (float) ($product?->sale_price ?: $product?->price);
                    $original = $displayVariant ? $displayVariant->effective_original_price : (float) ($product?->price ?? 0);
                    $hasSale = $original > $price;
                    $canMoveDirectly = $activeVariants->count() === 1 || $selectedVariant;
                @endphp

                <article class="wishlist-item-card soft-card">
                    <a class="wishlist-item-media" href="{{ route('products.show', $product->slug) }}" aria-label="View {{ $product->name }}">
                        @if ($image)
                            <img src="{{ $image }}" alt="{{ $product->name }} image" loading="lazy">
                        @else
                            <span>{{ strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                        @endif
                    </a>

                    <div class="wishlist-item-body">
                        <div class="d-flex align-items-start justify-content-between gap-3">
                            <div>
                                <h2 class="wishlist-item-title">
                                    <a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a>
                                </h2>
                                @if ($displayVariant)
                                    <p class="meta-note mb-2">
                                        {{ $displayVariant->color_name ?: 'Default' }} / {{ $displayVariant->size_label ?: 'One Size' }}
                                    </p>
                                @endif
                            </div>
                            <form action="{{ route('account.wishlist.destroy', $item) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button class="wishlist-remove-btn" type="submit" aria-label="Remove {{ $product->name }} from wishlist">Remove</button>
                            </form>
                        </div>

                        <div class="wishlist-price-row">
                            <span class="price">₹{{ number_format($price, 0) }}</span>
                            @if ($hasSale)
                                <span class="strike">₹{{ number_format($original, 0) }}</span>
                            @endif
                        </div>

                        <p class="wishlist-stock {{ $activeVariants->isNotEmpty() ? 'is-in' : 'is-out' }}">
                            {{ $activeVariants->isNotEmpty() ? 'In stock' : 'Out of stock' }}
                        </p>

                        <form action="{{ route('account.wishlist.move-to-cart', $item) }}" method="POST" class="wishlist-move-form">
                            @csrf
                            @if ($activeVariants->count() > 1)
                                <label for="wishlist-variant-{{ $item->id }}">Select color / size</label>
                                <select id="wishlist-variant-{{ $item->id }}" name="variant_id" required>
                                    <option value="">Choose an option</option>
                                    @foreach ($activeVariants as $variant)
                                        <option value="{{ $variant->id }}" @selected($selectedVariant && $selectedVariant->id === $variant->id)>
                                            {{ $variant->color_name ?: 'Default' }} / {{ $variant->size_label ?: 'One Size' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('variant_id')
                                    <p class="wishlist-field-error">{{ $message }}</p>
                                @enderror
                            @elseif ($activeVariants->count() === 1)
                                <input type="hidden" name="variant_id" value="{{ $activeVariants->first()->id }}">
                            @endif

                            <button class="btn btn-brand rounded-pill px-4" type="submit" @disabled($activeVariants->isEmpty())>
                                Move to Cart
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($items->hasPages())
            <div class="catalog-pagination mt-4">
                {{ $items->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @else
        <div class="soft-card p-4 p-lg-5 text-center">
            <span class="section-kicker d-block mb-2">Wishlist</span>
            <h2 class="section-title mb-3">Your wishlist is empty</h2>
            <p class="meta-note mb-4">Hover over product cards and tap the heart to save styles for later.</p>
            <a href="{{ route('home') }}" class="btn btn-brand rounded-pill px-4">Start shopping</a>
        </div>
    @endif
</section>
@endsection

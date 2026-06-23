@extends('layouts.admin')

@section('page_title', 'Edit Product')
@section('heading', 'Edit Product')

@section('content')
<section class="admin-card admin-form-card admin-form-card--wide">
    <div class="admin-card-header admin-card-header--actions-only">
        <a class="admin-link-button" href="{{ route('admin.products.show', $product) }}">Back</a>
    </div>

    @php
        $currentMainImage = old('main_image_current', $product->main_image ?? '');
        $mainImageUrl = old('main_image', \Illuminate\Support\Str::startsWith((string) $currentMainImage, ['http://', 'https://']) ? $currentMainImage : '');
    @endphp
    @php
        $selectedCategoryIds = collect(old('categories', $product->categories->pluck('id')->all()))
            ->map(fn ($value) => (string) $value)
            ->all();
    @endphp
    @php
        $collectionOptions = \App\Support\CollectionMenu::options();
    @endphp

    <form class="admin-form" action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="admin-extra-editor mb-4">
            <div>
                <label for="categories">Categories</label>
                <select id="categories" name="categories[]" multiple size="5" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(in_array((string) $category->id, $selectedCategoryIds, true))>{{ $category->name }}</option>
                    @endforeach
                </select>
                <p class="admin-field-help">Categories decide category pages. Homepage Display Sections decide homepage product blocks.</p>
                @error('categories') <p class="admin-field-error">{{ $message }}</p> @enderror
                @error('categories.*') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="mb-4">
            <label for="collection_type">Product type / collection type</label>
            <input id="collection_type" name="collection_type" type="text" value="{{ old('collection_type', $product->collection_type) }}" list="collection-type-options" placeholder="Example: Sarees, Casual Shirts, Custom type">
            <datalist id="collection-type-options">
                @foreach ($collectionOptions as $option)
                    <option value="{{ $option['label'] }}"></option>
                @endforeach
            </datalist>
            <p class="admin-field-help">Use a preset collection label or enter a custom type. This powers collection pages like Women > Sarees and Men > Casual Shirts.</p>
            @error('collection_type') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="admin-form-grid">
            <div>
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="active" @selected(old('status', $product->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $product->status) === 'inactive')>Inactive</option>
                </select>
                @error('status') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="name">Product name</label>
                <input id="name" data-slug-source="#slug" name="name" type="text" value="{{ old('name', $product->name) }}" required>
                @error('name') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="slug">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $product->slug) }}" required>
                @error('slug') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="short_description">Short description</label>
            <input id="short_description" name="short_description" type="text" value="{{ old('short_description', $product->short_description) }}" required>
            @error('short_description') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="long_description">Long description</label>
            <textarea id="long_description" name="long_description" rows="4" required>{{ old('long_description', $product->long_description) }}</textarea>
            @error('long_description') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="admin-form-grid">
            <div>
                <label for="price">Price</label>
                <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $product->price) }}" required>
                @error('price') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="sale_price">Sale price</label>
                <input id="sale_price" name="sale_price" type="number" min="0" step="0.01" value="{{ old('sale_price', $product->sale_price) }}">
                @error('sale_price') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label>Total stock</label>
                <input type="number" value="{{ (int) $product->stock }}" readonly disabled>
                <p class="admin-field-help">Synced automatically from variant stock totals.</p>
            </div>
        </div>

        @include('admin.products.variant-repeater', [
            'variantRows' => old('variants', $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'color_name' => $variant->color_name,
                'color_code' => $variant->color_code,
                'size_label' => $variant->size_label,
                'stock_quantity' => $variant->stock_quantity,
                'price_adjustment' => $variant->price_adjustment,
                'sku' => $variant->sku,
                'main_image' => $variant->main_image,
                'gallery_images' => $variant->gallery_images ?? [],
                'is_active' => $variant->is_active,
                'sort_order' => $variant->sort_order,
            ])->all()),
        ])

        <div class="admin-extra-editor mt-4">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <label class="form-label mb-1">Homepage Display Sections</label>
                    <p class="admin-field-help mb-0">Use these controls to decide where this product appears on the homepage. Badge text and sort order belong here too.</p>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="badge_text">Badge text</label>
                    <input id="badge_text" name="badge_text" type="text" value="{{ old('badge_text', $product->badge_text) }}" placeholder="Optional homepage badge">
                    @error('badge_text') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="col-md-6">
                    <label for="homepage_sort_order">Homepage sort order</label>
                    <input id="homepage_sort_order" name="homepage_sort_order" type="number" min="0" step="1" value="{{ old('homepage_sort_order', $product->homepage_sort_order) }}" placeholder="Lower shows first">
                    @error('homepage_sort_order') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="row g-3">
                @foreach ([
                    'show_trending' => 'Show in Trending Now',
                    'show_new_arrival' => 'Show in New Arrivals',
                    'show_best_seller' => 'Show in Best Sellers',
                    'show_offer' => 'Show in Offers',
                    'show_festive' => 'Show in Festive / Seasonal',
                ] as $field => $label)
                    <div class="col-md-6 col-lg-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="{{ $field }}" name="{{ $field }}" @checked(old($field, $product->{$field}))>
                            <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @include('admin.pages.image-field', [
            'sectionKey' => 'product-main',
            'label' => 'Main image',
            'fieldName' => 'main_image',
            'fileName' => 'main_image_file',
            'currentName' => 'main_image_current',
            'removeName' => 'main_image_remove',
            'currentValue' => $currentMainImage,
            'urlValue' => $mainImageUrl,
            'help' => 'Upload an image or paste a direct image URL.',
        ])

        @include('admin.products.gallery-images-field', [
            'galleryImagesValue' => old('gallery_images', ! empty($product->gallery_images) ? implode("\n", $product->gallery_images) : ''),
            'existingGalleryImages' => $product->gallery_images ?? [],
        ])

        <div class="admin-form-actions">
            <button type="submit">Save Product</button>
            <a class="admin-link-button" href="{{ route('admin.products.show', $product) }}">Cancel</a>
        </div>
    </form>
</section>
@endsection

@section('scripts')
    @include('admin.partials.slug-script')
@endsection

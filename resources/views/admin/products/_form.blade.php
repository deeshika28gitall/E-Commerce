@php
    $isEdit = isset($product) && $product?->exists;
    $currentMainImage = old('main_image_current', $isEdit ? ($product->main_image ?? '') : '');
    $mainImageUrl = old('main_image', \Illuminate\Support\Str::startsWith((string) $currentMainImage, ['http://', 'https://']) ? $currentMainImage : '');
    $selectedCategoryIds = collect(old('categories', $isEdit ? $product->categories->pluck('id')->all() : []))
        ->map(fn ($value) => (string) $value)
        ->all();
    $collectionOptions = \App\Support\CollectionMenu::options();
    $errorKeys = collect($errors->getBag('default')->keys());
    $hasErrors = static fn (array $keys): bool => $errorKeys->contains(function ($key) use ($keys): bool {
        foreach ($keys as $prefix) {
            if ($key === $prefix || \Illuminate\Support\Str::startsWith($key, $prefix . '.') || \Illuminate\Support\Str::startsWith($key, $prefix)) {
                return true;
            }
        }

        return false;
    });
    $sections = [
        'basic' => $hasErrors(['name', 'status']),
        'pricing' => $hasErrors(['short_description', 'long_description', 'price', 'sale_price', 'sku', 'barcode', 'low_stock_threshold', 'track_inventory', 'allow_backorder']),
        'categories' => $hasErrors(['categories', 'collection_type']),
        'variants' => $hasErrors(['variants']),
        'homepage' => $hasErrors(['badge_text', 'homepage_sort_order', 'show_trending', 'show_new_arrival', 'show_best_seller', 'show_offer', 'show_festive']),
        'images' => $hasErrors(['main_image', 'main_image_file', 'gallery_images', 'gallery_image_files', 'gallery_images_remove']),
        'seo' => $hasErrors(['slug']),
    ];
    $firstOpen = collect($sections)->filter()->keys()->first() ?: 'basic';
    $accordionId = $isEdit ? 'productEditAccordion' : 'productCreateAccordion';
    $cancelUrl = $isEdit ? route('admin.products.show', $product) : route('admin.products.index');
    $formAction = $isEdit ? route('admin.products.update', $product) : route('admin.products.store');
@endphp

<form class="admin-form admin-product-form" action="{{ $formAction }}" method="POST" enctype="multipart/form-data" data-admin-product-form>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="admin-product-accordion accordion" id="{{ $accordionId }}">
        <section class="admin-product-accordion-item">
            <button class="admin-product-accordion-toggle {{ $firstOpen === 'basic' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}-basic" aria-expanded="{{ $firstOpen === 'basic' ? 'true' : 'false' }}">
                <span>
                    <strong>Basic Product Details</strong>
                </span>
                <span class="admin-product-accordion-icon">▾</span>
            </button>
            <div id="{{ $accordionId }}-basic" class="accordion-collapse collapse {{ $firstOpen === 'basic' ? 'show' : '' }}" data-bs-parent="#{{ $accordionId }}">
                <div class="admin-product-accordion-body">
                    <div class="admin-form-grid">
                        <div>
                            <label for="status">Status</label>
                            <select id="status" name="status" required>
                                <option value="active" @selected(old('status', $isEdit ? $product->status : 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $isEdit ? $product->status : null) === 'inactive')>Inactive</option>
                            </select>
                            @error('status') <p class="admin-field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="name">Product name</label>
                            <input id="name" data-slug-source="#slug" name="name" type="text" value="{{ old('name', $isEdit ? $product->name : '') }}" required>
                            @error('name') <p class="admin-field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-product-accordion-item">
            <button class="admin-product-accordion-toggle {{ $firstOpen === 'pricing' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}-pricing" aria-expanded="{{ $firstOpen === 'pricing' ? 'true' : 'false' }}">
                <span>
                    <strong>Pricing & Description</strong>
                </span>
                <span class="admin-product-accordion-icon">▾</span>
            </button>
            <div id="{{ $accordionId }}-pricing" class="accordion-collapse collapse {{ $firstOpen === 'pricing' ? 'show' : '' }}" data-bs-parent="#{{ $accordionId }}">
                <div class="admin-product-accordion-body">
                    <div class="admin-form-grid">
                        <div>
                            <label for="price">Price</label>
                            <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $isEdit ? $product->price : '') }}" required>
                            @error('price') <p class="admin-field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="sale_price">Sale price</label>
                            <input id="sale_price" name="sale_price" type="number" min="0" step="0.01" value="{{ old('sale_price', $isEdit ? $product->sale_price : '') }}">
                            @error('sale_price') <p class="admin-field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label>Total stock</label>
                            <input type="number" value="{{ $isEdit ? (int) $product->stock : 0 }}" readonly disabled>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="short_description">Short description</label>
                        <input id="short_description" name="short_description" type="text" value="{{ old('short_description', $isEdit ? $product->short_description : '') }}" required>
                        @error('short_description') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-3">
                        <label for="long_description">Long description</label>
                        <textarea id="long_description" name="long_description" rows="4" required>{{ old('long_description', $isEdit ? $product->long_description : '') }}</textarea>
                        @error('long_description') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="admin-extra-editor mt-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <label class="form-label mb-1">Inventory controls</label>
                            </div>
                        </div>
                        <div class="admin-form-grid">
                            <div>
                                <label for="sku">Product SKU</label>
                                <input id="sku" name="sku" type="text" value="{{ old('sku', $isEdit ? $product->sku : '') }}" placeholder="Optional SKU">
                                @error('sku') <p class="admin-field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="barcode">Barcode</label>
                                <input id="barcode" name="barcode" type="text" value="{{ old('barcode', $isEdit ? $product->barcode : '') }}" placeholder="Optional barcode">
                                @error('barcode') <p class="admin-field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="low_stock_threshold">Low stock threshold</label>
                                <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" step="1" value="{{ old('low_stock_threshold', $isEdit ? ($product->low_stock_threshold ?? 5) : 5) }}">
                                @error('low_stock_threshold') <p class="admin-field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <input type="hidden" name="track_inventory" value="0">
                                <label class="variant-active-control">
                                    <input class="form-check-input" type="checkbox" role="switch" name="track_inventory" value="1" @checked(old('track_inventory', $isEdit ? ($product->track_inventory ?? true) : true))>
                                    <span>Track inventory</span>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <input type="hidden" name="allow_backorder" value="0">
                                <label class="variant-active-control">
                                    <input class="form-check-input" type="checkbox" role="switch" name="allow_backorder" value="1" @checked(old('allow_backorder', $isEdit ? $product->allow_backorder : false))>
                                    <span>Allow backorder</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-product-accordion-item">
            <button class="admin-product-accordion-toggle {{ $firstOpen === 'categories' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}-categories" aria-expanded="{{ $firstOpen === 'categories' ? 'true' : 'false' }}">
                <span>
                    <strong>Categories & Collection</strong>
                </span>
                <span class="admin-product-accordion-icon">▾</span>
            </button>
            <div id="{{ $accordionId }}-categories" class="accordion-collapse collapse {{ $firstOpen === 'categories' ? 'show' : '' }}" data-bs-parent="#{{ $accordionId }}">
                <div class="admin-product-accordion-body">
                    <div class="admin-extra-editor">
                        <div>
                            <label for="categories">Categories</label>
                            <select id="categories" name="categories[]" multiple size="5" required>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(in_array((string) $category->id, $selectedCategoryIds, true))>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('categories') <p class="admin-field-error">{{ $message }}</p> @enderror
                            @error('categories.*') <p class="admin-field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="collection_type">Product type / collection type</label>
                        <input id="collection_type" name="collection_type" type="text" value="{{ old('collection_type', $isEdit ? $product->collection_type : '') }}" list="collection-type-options" placeholder="Example: Sarees, Casual Shirts, Custom type">
                        <datalist id="collection-type-options">
                            @foreach ($collectionOptions as $option)
                                <option value="{{ $option['label'] }}"></option>
                            @endforeach
                        </datalist>
                        @error('collection_type') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-product-accordion-item">
            <button class="admin-product-accordion-toggle {{ $firstOpen === 'variants' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}-variants" aria-expanded="{{ $firstOpen === 'variants' ? 'true' : 'false' }}">
                <span>
                    <strong>Variants & Inventory</strong>
                </span>
                <span class="admin-product-accordion-icon">▾</span>
            </button>
            <div id="{{ $accordionId }}-variants" class="accordion-collapse collapse {{ $firstOpen === 'variants' ? 'show' : '' }}" data-bs-parent="#{{ $accordionId }}">
                <div class="admin-product-accordion-body">
                    @include('admin.products.variant-repeater', [
                        'variantRows' => old('variants', $isEdit ? $product->variants->map(fn ($variant) => [
                            'id' => $variant->id,
                            'color_name' => $variant->color_name,
                            'color_code' => $variant->color_code,
                            'size_label' => $variant->size_label,
                            'stock_quantity' => $variant->stock_quantity,
                            'low_stock_threshold' => $variant->low_stock_threshold,
                            'track_inventory' => $variant->track_inventory,
                            'allow_backorder' => $variant->allow_backorder,
                            'barcode' => $variant->barcode,
                            'price_adjustment' => $variant->price_adjustment,
                            'sku' => $variant->sku,
                            'main_image' => $variant->main_image,
                            'gallery_images' => $variant->gallery_images ?? [],
                            'is_active' => $variant->is_active,
                            'sort_order' => $variant->sort_order,
                        ])->all() : []),
                    ])
                </div>
            </div>
        </section>

        <section class="admin-product-accordion-item">
            <button class="admin-product-accordion-toggle {{ $firstOpen === 'homepage' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}-homepage" aria-expanded="{{ $firstOpen === 'homepage' ? 'true' : 'false' }}">
                <span>
                    <strong>Homepage Display Sections</strong>
                </span>
                <span class="admin-product-accordion-icon">▾</span>
            </button>
            <div id="{{ $accordionId }}-homepage" class="accordion-collapse collapse {{ $firstOpen === 'homepage' ? 'show' : '' }}" data-bs-parent="#{{ $accordionId }}">
                <div class="admin-product-accordion-body">
                    <div class="admin-extra-editor">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="badge_text">Badge text</label>
                                <input id="badge_text" name="badge_text" type="text" value="{{ old('badge_text', $isEdit ? $product->badge_text : '') }}" placeholder="Optional homepage badge">
                                @error('badge_text') <p class="admin-field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="homepage_sort_order">Homepage sort order</label>
                                <input id="homepage_sort_order" name="homepage_sort_order" type="number" min="0" step="1" value="{{ old('homepage_sort_order', $isEdit ? $product->homepage_sort_order : '') }}" placeholder="Lower shows first">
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
                                        <input class="form-check-input admin-toggle-switch" type="checkbox" role="switch" value="1" id="{{ $field }}" name="{{ $field }}" @checked(old($field, $isEdit ? $product->{$field} : false))>
                                        <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-product-accordion-item">
            <button class="admin-product-accordion-toggle {{ $firstOpen === 'images' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}-images" aria-expanded="{{ $firstOpen === 'images' ? 'true' : 'false' }}">
                <span>
                    <strong>Product Images & Gallery</strong>
                </span>
                <span class="admin-product-accordion-icon">▾</span>
            </button>
            <div id="{{ $accordionId }}-images" class="accordion-collapse collapse {{ $firstOpen === 'images' ? 'show' : '' }}" data-bs-parent="#{{ $accordionId }}">
                <div class="admin-product-accordion-body">
                    @include('admin.pages.image-field', [
                        'sectionKey' => 'product-main',
                        'label' => 'Main image',
                        'fieldName' => 'main_image',
                        'fileName' => 'main_image_file',
                        'currentName' => 'main_image_current',
                        'removeName' => 'main_image_remove',
                        'currentValue' => $currentMainImage,
                        'urlValue' => $mainImageUrl,
                    ])

                    @include('admin.products.gallery-images-field', [
                        'galleryImagesValue' => old('gallery_images', $isEdit && ! empty($product->gallery_images) ? implode("\n", $product->gallery_images) : ''),
                        'existingGalleryImages' => $isEdit ? ($product->gallery_images ?? []) : [],
                    ])
                </div>
            </div>
        </section>

        <section class="admin-product-accordion-item">
            <button class="admin-product-accordion-toggle {{ $firstOpen === 'seo' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}-seo" aria-expanded="{{ $firstOpen === 'seo' ? 'true' : 'false' }}">
                <span>
                    <strong>SEO / Extra Content</strong>
                </span>
                <span class="admin-product-accordion-icon">▾</span>
            </button>
            <div id="{{ $accordionId }}-seo" class="accordion-collapse collapse {{ $firstOpen === 'seo' ? 'show' : '' }}" data-bs-parent="#{{ $accordionId }}">
                <div class="admin-product-accordion-body">
                    <div>
                        <label for="slug">Slug</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug', $isEdit ? $product->slug : '') }}" required>
                        @error('slug') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="admin-product-save-bar">
        <div>
            <strong>{{ $isEdit ? 'Update product' : 'Create product' }}</strong>
        </div>
        <div class="admin-product-save-actions">
            <button type="submit">Save Product</button>
            <a class="admin-link-button" href="{{ $cancelUrl }}">Cancel</a>
            <button type="button" class="admin-link-button" data-product-variant-add-sticky data-product-variant-section="#{{ $accordionId }}-variants">Add Variant</button>
        </div>
    </div>
</form>

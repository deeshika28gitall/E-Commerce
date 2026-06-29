@php
    $sizePresets = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'Free Size', 'One Size'];
    $colorPresets = [
        'Black', 'White', 'Red', 'Blue', 'Green', 'Yellow', 'Pink', 'Purple', 'Orange', 'Brown',
        'Beige', 'Grey', 'Maroon', 'Navy', 'Gold', 'Silver', 'Cream', 'Peach', 'Mustard', 'Teal', 'Olive',
    ];
    $legacyColorFillers = ['Default', 'Other', 'Unknown'];
    $cleanColorValue = static function ($value) use ($legacyColorFillers): string {
        $value = trim((string) ($value ?? ''));

        return in_array($value, $legacyColorFillers, true) ? '' : $value;
    };
    $pricePresets = [
        '' => 'Same price',
        '100' => '+ ₹100',
        '200' => '+ ₹200',
        '500' => '+ ₹500',
        '1000' => '+ ₹1000',
        '-100' => '- ₹100',
        '-200' => '- ₹200',
    ];

    $variantRows = collect($variantRows ?? [])
        ->map(function ($variant, $index) {
            $row = is_array($variant) ? $variant : (array) $variant;
            $row['id'] = $row['id'] ?? null;
            $row['color_name'] = $row['color_name'] ?? '';
            $row['color_code'] = $row['color_code'] ?? '';
            $row['size_label'] = $row['size_label'] ?? '';
            $row['stock_quantity'] = $row['stock_quantity'] ?? 0;
            $row['low_stock_threshold'] = $row['low_stock_threshold'] ?? 5;
            $row['track_inventory'] = array_key_exists('track_inventory', $row) ? (bool) $row['track_inventory'] : true;
            $row['allow_backorder'] = array_key_exists('allow_backorder', $row) ? (bool) $row['allow_backorder'] : false;
            $row['price_adjustment'] = $row['price_adjustment'] ?? '';
            $row['sku'] = $row['sku'] ?? '';
            $row['barcode'] = $row['barcode'] ?? '';
            $row['main_image'] = $row['main_image'] ?? '';
            $row['gallery_images'] = $row['gallery_images'] ?? [];
            $row['is_active'] = array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true;
            $row['sort_order'] = $row['sort_order'] ?? $index;

            return $row;
        })
        ->values();

    if ($variantRows->isEmpty()) {
        $variantRows = collect([
            [
                'id' => null,
                'color_name' => '',
                'color_code' => '',
                'size_label' => '',
                'stock_quantity' => 0,
                'low_stock_threshold' => 5,
                'track_inventory' => true,
                'allow_backorder' => false,
                'price_adjustment' => '',
                'sku' => '',
                'barcode' => '',
                'main_image' => '',
                'gallery_images' => [],
                'is_active' => true,
                'sort_order' => 0,
            ],
        ]);
    }

    $variantErrorKeys = collect($errors->getBag('default')->keys());
@endphp

<section class="admin-variant-section admin-extra-editor mt-4" data-product-variant-repeater>
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
        <div>
            <label class="form-label mb-1">Color and size variants</label>
        </div>
        <button type="button" class="admin-link-button" data-product-variant-add-row>Add variant row</button>
    </div>

    <div class="admin-variant-rows" data-product-variant-rows>
        @foreach ($variantRows as $index => $variant)
            @php
                $variantHasError = $variantErrorKeys->contains(fn ($key) => \Illuminate\Support\Str::startsWith($key, 'variants.' . $index . '.'));
                $variantPanelId = 'variant-panel-' . $index;
                $savedColor = trim((string) $variant['color_name']);
                $savedColor = in_array($savedColor, $legacyColorFillers, true) ? '' : $savedColor;
                $selectedColor = old('variants.' . $index . '.color_choice', in_array($savedColor, $colorPresets, true) ? $savedColor : ($savedColor !== '' ? 'Other' : ''));
                $customColor = $cleanColorValue(old('variants.' . $index . '.color_custom', $selectedColor === 'Other' ? $savedColor : ''));
                $hiddenColor = $cleanColorValue(old('variants.' . $index . '.color_name', $savedColor));
                $selectedSize = old('variants.' . $index . '.size_choice', in_array($variant['size_label'], $sizePresets, true) ? $variant['size_label'] : ($variant['size_label'] !== '' ? 'Other' : ''));
                $customSize = old('variants.' . $index . '.size_custom', $selectedSize === 'Other' ? $variant['size_label'] : '');
                $priceValue = old('variants.' . $index . '.price_adjustment', $variant['price_adjustment']);
                $normalizedPrice = $priceValue === null || $priceValue === '' || (float) $priceValue === 0.0 ? '' : (string) (float) $priceValue;
                $pricePresetKeys = collect(array_keys($pricePresets))->map(fn ($value) => $value === '' ? '' : (string) (float) $value)->all();
                $selectedPrice = old('variants.' . $index . '.price_adjustment_choice', in_array($normalizedPrice, $pricePresetKeys, true) ? $normalizedPrice : 'Other');
                $customPrice = old('variants.' . $index . '.price_adjustment_custom', $selectedPrice === 'Other' ? $priceValue : '');
                $currentVariantMainImage = old('variants.' . $index . '.main_image_current', $variant['main_image']);
                $variantMainImageUrl = old('variants.' . $index . '.main_image', \Illuminate\Support\Str::startsWith((string) $currentVariantMainImage, ['http://', 'https://']) ? $currentVariantMainImage : '');
                $variantGalleryValue = old('variants.' . $index . '.gallery_images', is_array($variant['gallery_images']) ? implode("\n", $variant['gallery_images']) : (string) $variant['gallery_images']);
                $summaryColor = $hiddenColor ?: $customColor ?: $selectedColor ?: 'Color';
                $summarySize = old('variants.' . $index . '.size_label', $variant['size_label']) ?: $customSize ?: $selectedSize ?: 'Size';
                $summarySku = old('variants.' . $index . '.sku', $variant['sku']) ?: 'No SKU';
                $summaryStock = (int) old('variants.' . $index . '.stock_quantity', $variant['stock_quantity']);
                $summaryThreshold = (int) old('variants.' . $index . '.low_stock_threshold', $variant['low_stock_threshold']);
                $summaryActive = (bool) old('variants.' . $index . '.is_active', $variant['is_active']);
                $summaryStockLabel = $summaryStock <= 0 ? 'Out of stock' : ($summaryStock <= $summaryThreshold ? 'Low stock' : 'In Stock');
            @endphp
            <div class="admin-variant-row" data-product-variant-row>
                <input type="hidden" name="variants[{{ $index }}][id]" value="{{ old('variants.' . $index . '.id', $variant['id']) }}">
                <input type="hidden" name="variants[{{ $index }}][sort_order]" value="{{ old('variants.' . $index . '.sort_order', $variant['sort_order'] ?? $index) }}">

                <div class="variant-card-header">
                    <button type="button" class="variant-summary-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $variantPanelId }}" aria-expanded="{{ $variantHasError ? 'true' : 'false' }}" aria-controls="{{ $variantPanelId }}">
                        <span class="variant-card-title">Variant #{{ $loop->iteration }}</span>
                        <strong data-variant-summary-title>{{ $summaryColor }} / {{ $summarySize }}</strong>
                        <span data-variant-summary-sku>SKU: {{ $summarySku }}</span>
                        <span data-variant-summary-stock>Stock: {{ $summaryStock }}</span>
                        <span class="admin-variant-status-badge {{ $summaryStock <= 0 ? 'is-danger' : ($summaryStock <= $summaryThreshold ? 'is-warning' : 'is-positive') }}" data-variant-summary-stock-badge>{{ $summaryStockLabel }}</span>
                        <span class="admin-variant-status-badge {{ $summaryActive ? 'is-positive' : 'is-neutral' }}" data-variant-summary-active>{{ $summaryActive ? 'Active' : 'Inactive' }}</span>
                    </button>
                    <div class="variant-card-actions">
                        <button type="button" class="admin-link-button" data-bs-toggle="collapse" data-bs-target="#{{ $variantPanelId }}" aria-expanded="{{ $variantHasError ? 'true' : 'false' }}">Edit Variant</button>
                        <button type="button" class="admin-link-button variant-card-remove" data-product-variant-remove-row>Remove</button>
                    </div>
                </div>

                <div id="{{ $variantPanelId }}" class="variant-card-body collapse {{ $variantHasError ? 'show' : '' }}">
                <div class="admin-variant-grid">
                    <div class="variant-preset-field" data-variant-preset-field data-preset-type="color">
                        <label>Color name</label>
                        <select name="variants[{{ $index }}][color_choice]" data-variant-preset-select data-target-input="[data-color-name-input]">
                            <option value="">Select color</option>
                            @foreach ($colorPresets as $color)
                                <option value="{{ $color }}" @selected($selectedColor === $color)>{{ $color }}</option>
                            @endforeach
                            <option value="Other" @selected($selectedColor === 'Other')>Other</option>
                        </select>
                        <input type="text" name="variants[{{ $index }}][color_custom]" value="{{ $customColor }}" placeholder="Enter custom color" data-variant-custom-input>
                        <input type="hidden" name="variants[{{ $index }}][color_name]" value="{{ $hiddenColor }}" data-color-name-input>
                        @error('variants.' . $index . '.color_name') <p class="admin-field-error">{{ $message }}</p> @enderror
                        @error('variants.' . $index . '.color_custom') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label>Color code</label>
                        <input type="text" name="variants[{{ $index }}][color_code]" value="{{ old('variants.' . $index . '.color_code', $variant['color_code']) }}" placeholder="#f4a6a6" data-color-code-input>
                        @error('variants.' . $index . '.color_code') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="variant-preset-field" data-variant-preset-field data-preset-type="size">
                        <label>Size</label>
                        <select name="variants[{{ $index }}][size_choice]" data-variant-preset-select data-target-input="[data-size-label-input]">
                            <option value="">Select size</option>
                            @foreach ($sizePresets as $size)
                                <option value="{{ $size }}" @selected($selectedSize === $size)>{{ $size }}</option>
                            @endforeach
                            <option value="Other" @selected($selectedSize === 'Other')>Other</option>
                        </select>
                        <input type="text" name="variants[{{ $index }}][size_custom]" value="{{ $customSize }}" placeholder="Enter custom size" data-variant-custom-input>
                        <input type="hidden" name="variants[{{ $index }}][size_label]" value="{{ old('variants.' . $index . '.size_label', $variant['size_label']) }}" data-size-label-input>
                        @error('variants.' . $index . '.size_label') <p class="admin-field-error">{{ $message }}</p> @enderror
                        @error('variants.' . $index . '.size_custom') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label>Stock</label>
                        <input type="number" min="0" step="1" name="variants[{{ $index }}][stock_quantity]" value="{{ old('variants.' . $index . '.stock_quantity', $variant['stock_quantity']) }}" required>
                        @error('variants.' . $index . '.stock_quantity') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label>SKU</label>
                        <input type="text" name="variants[{{ $index }}][sku]" value="{{ old('variants.' . $index . '.sku', $variant['sku']) }}" placeholder="Optional SKU">
                        @error('variants.' . $index . '.sku') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label>Barcode</label>
                        <input type="text" name="variants[{{ $index }}][barcode]" value="{{ old('variants.' . $index . '.barcode', $variant['barcode']) }}" placeholder="Optional barcode">
                        @error('variants.' . $index . '.barcode') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label>Low stock threshold</label>
                        <input type="number" min="0" step="1" name="variants[{{ $index }}][low_stock_threshold]" value="{{ old('variants.' . $index . '.low_stock_threshold', $variant['low_stock_threshold']) }}">
                        @error('variants.' . $index . '.low_stock_threshold') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="variant-preset-field" data-variant-preset-field data-preset-type="price">
                        <label>Price adjustment</label>
                        <select name="variants[{{ $index }}][price_adjustment_choice]" data-variant-preset-select data-target-input="[data-price-adjustment-input]">
                            @foreach ($pricePresets as $value => $label)
                                @php $optionValue = $value === '' ? '' : (string) (float) $value; @endphp
                                <option value="{{ $optionValue }}" @selected($selectedPrice === $optionValue)>{{ $label }}</option>
                            @endforeach
                            <option value="Other" @selected($selectedPrice === 'Other')>Other</option>
                        </select>
                        <input type="number" step="0.01" name="variants[{{ $index }}][price_adjustment_custom]" value="{{ $customPrice }}" placeholder="Enter custom price adjustment" data-variant-custom-input>
                        <input type="hidden" name="variants[{{ $index }}][price_adjustment]" value="{{ old('variants.' . $index . '.price_adjustment', $variant['price_adjustment']) }}" data-price-adjustment-input>
                        @error('variants.' . $index . '.price_adjustment') <p class="admin-field-error">{{ $message }}</p> @enderror
                        @error('variants.' . $index . '.price_adjustment_custom') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="variant-media-grid">
                    <div>
                        <label>Variant main image</label>
                        <input type="text" name="variants[{{ $index }}][main_image]" value="{{ $variantMainImageUrl }}" placeholder="Paste image URL or upload a file">
                        <input type="hidden" name="variants[{{ $index }}][main_image_current]" value="{{ $currentVariantMainImage }}">
                        <label class="variant-media-upload">
                            <span>Upload main image</span>
                            <input type="file" name="variants[{{ $index }}][main_image_file]" accept="image/*">
                        </label>
                        <div class="variant-main-preview" data-variant-main-preview>
                            <span class="variant-preview-empty" data-variant-main-empty>No preview selected</span>
                        </div>
                        @if ($currentVariantMainImage)
                            <label class="variant-remove-check">
                                <input type="checkbox" name="variants[{{ $index }}][main_image_remove]" value="1">
                                <span>Remove current main image</span>
                            </label>
                        @endif
                        @error('variants.' . $index . '.main_image') <p class="admin-field-error">{{ $message }}</p> @enderror
                        @error('variants.' . $index . '.main_image_file') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label>Variant gallery images</label>
                        <textarea name="variants[{{ $index }}][gallery_images]" rows="3" placeholder="One image URL or storage path per line">{{ $variantGalleryValue }}</textarea>
                        <label class="variant-media-upload">
                            <span>Upload gallery images</span>
                            <input type="file" name="variants[{{ $index }}][gallery_image_files][]" accept="image/*" multiple>
                        </label>
                        <div class="variant-gallery-preview" data-variant-gallery-preview>
                            <span class="variant-preview-empty" data-variant-gallery-empty>No preview selected</span>
                        </div>
                        @error('variants.' . $index . '.gallery_images') <p class="admin-field-error">{{ $message }}</p> @enderror
                        @error('variants.' . $index . '.gallery_image_files') <p class="admin-field-error">{{ $message }}</p> @enderror
                        @error('variants.' . $index . '.gallery_image_files.*') <p class="admin-field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="variant-active-row">
                    <label class="variant-active-label">Active</label>
                    <label class="variant-active-control">
                        <input class="form-check-input" type="checkbox" role="switch" name="variants[{{ $index }}][is_active]" value="1" @checked(old('variants.' . $index . '.is_active', $variant['is_active']))>
                        <span>Enabled</span>
                    </label>
                    <input type="hidden" name="variants[{{ $index }}][track_inventory]" value="0">
                    <label class="variant-active-control">
                        <input class="form-check-input" type="checkbox" role="switch" name="variants[{{ $index }}][track_inventory]" value="1" @checked(old('variants.' . $index . '.track_inventory', $variant['track_inventory']))>
                        <span>Track inventory</span>
                    </label>
                    <input type="hidden" name="variants[{{ $index }}][allow_backorder]" value="0">
                    <label class="variant-active-control">
                        <input class="form-check-input" type="checkbox" role="switch" name="variants[{{ $index }}][allow_backorder]" value="1" @checked(old('variants.' . $index . '.allow_backorder', $variant['allow_backorder']))>
                        <span>Allow backorder</span>
                    </label>
                </div>
                </div>
            </div>
        @endforeach
    </div>

    <template data-product-variant-template>
        <div class="admin-variant-row" data-product-variant-row>
            <input type="hidden" name="variants[__INDEX__][id]" value="">
            <input type="hidden" name="variants[__INDEX__][sort_order]" value="__INDEX__">

            <div class="variant-card-header">
                <button type="button" class="variant-summary-toggle" data-bs-toggle="collapse" data-bs-target="#variant-panel-__INDEX__" aria-expanded="true" aria-controls="variant-panel-__INDEX__">
                    <span class="variant-card-title">Variant #__NUMBER__</span>
                    <strong data-variant-summary-title>Color / Size</strong>
                    <span data-variant-summary-sku>SKU: No SKU</span>
                    <span data-variant-summary-stock>Stock: 0</span>
                    <span class="admin-variant-status-badge is-danger" data-variant-summary-stock-badge>Out of stock</span>
                    <span class="admin-variant-status-badge is-positive" data-variant-summary-active>Active</span>
                </button>
                <div class="variant-card-actions">
                    <button type="button" class="admin-link-button" data-bs-toggle="collapse" data-bs-target="#variant-panel-__INDEX__" aria-expanded="true">Edit Variant</button>
                    <button type="button" class="admin-link-button variant-card-remove" data-product-variant-remove-row>Remove</button>
                </div>
            </div>

            <div id="variant-panel-__INDEX__" class="variant-card-body collapse show">
            <div class="admin-variant-grid">
                <div class="variant-preset-field" data-variant-preset-field data-preset-type="color">
                    <label>Color name</label>
                    <select name="variants[__INDEX__][color_choice]" data-variant-preset-select data-target-input="[data-color-name-input]">
                        <option value="">Select color</option>
                        @foreach ($colorPresets as $color)
                            <option value="{{ $color }}">{{ $color }}</option>
                        @endforeach
                        <option value="Other">Other</option>
                    </select>
                    <input type="text" name="variants[__INDEX__][color_custom]" value="" placeholder="Enter custom color" data-variant-custom-input>
                    <input type="hidden" name="variants[__INDEX__][color_name]" value="" data-color-name-input>
                </div>
                <div>
                    <label>Color code</label>
                    <input type="text" name="variants[__INDEX__][color_code]" value="" placeholder="#f4a6a6" data-color-code-input>
                </div>
                <div class="variant-preset-field" data-variant-preset-field data-preset-type="size">
                    <label>Size</label>
                    <select name="variants[__INDEX__][size_choice]" data-variant-preset-select data-target-input="[data-size-label-input]">
                        <option value="">Select size</option>
                        @foreach ($sizePresets as $size)
                            <option value="{{ $size }}">{{ $size }}</option>
                        @endforeach
                        <option value="Other">Other</option>
                    </select>
                    <input type="text" name="variants[__INDEX__][size_custom]" value="" placeholder="Enter custom size" data-variant-custom-input>
                    <input type="hidden" name="variants[__INDEX__][size_label]" value="" data-size-label-input>
                </div>
                <div>
                    <label>Stock</label>
                    <input type="number" min="0" step="1" name="variants[__INDEX__][stock_quantity]" value="0" required>
                </div>
                <div>
                    <label>SKU</label>
                    <input type="text" name="variants[__INDEX__][sku]" value="" placeholder="Optional SKU">
                </div>
                <div>
                    <label>Barcode</label>
                    <input type="text" name="variants[__INDEX__][barcode]" value="" placeholder="Optional barcode">
                </div>
                <div>
                    <label>Low stock threshold</label>
                    <input type="number" min="0" step="1" name="variants[__INDEX__][low_stock_threshold]" value="5">
                </div>
                <div class="variant-preset-field" data-variant-preset-field data-preset-type="price">
                    <label>Price adjustment</label>
                    <select name="variants[__INDEX__][price_adjustment_choice]" data-variant-preset-select data-target-input="[data-price-adjustment-input]">
                        @foreach ($pricePresets as $value => $label)
                            @php $optionValue = $value === '' ? '' : (string) (float) $value; @endphp
                            <option value="{{ $optionValue }}">{{ $label }}</option>
                        @endforeach
                        <option value="Other">Other</option>
                    </select>
                    <input type="number" step="0.01" name="variants[__INDEX__][price_adjustment_custom]" value="" placeholder="Enter custom price adjustment" data-variant-custom-input>
                    <input type="hidden" name="variants[__INDEX__][price_adjustment]" value="" data-price-adjustment-input>
                </div>
            </div>

            <div class="variant-media-grid">
                <div>
                    <label>Variant main image</label>
                    <input type="text" name="variants[__INDEX__][main_image]" value="" placeholder="Paste image URL or upload a file">
                    <input type="hidden" name="variants[__INDEX__][main_image_current]" value="">
                    <label class="variant-media-upload">
                        <span>Upload main image</span>
                        <input type="file" name="variants[__INDEX__][main_image_file]" accept="image/*">
                    </label>
                    <div class="variant-main-preview" data-variant-main-preview>
                        <span class="variant-preview-empty" data-variant-main-empty>No preview selected</span>
                    </div>
                </div>
                <div>
                    <label>Variant gallery images</label>
                    <textarea name="variants[__INDEX__][gallery_images]" rows="3" placeholder="One image URL or storage path per line"></textarea>
                    <label class="variant-media-upload">
                        <span>Upload gallery images</span>
                        <input type="file" name="variants[__INDEX__][gallery_image_files][]" accept="image/*" multiple>
                    </label>
                    <div class="variant-gallery-preview" data-variant-gallery-preview>
                        <span class="variant-preview-empty" data-variant-gallery-empty>No preview selected</span>
                    </div>
                </div>
            </div>

            <div class="variant-active-row">
                <label class="variant-active-label">Active</label>
                <label class="variant-active-control">
                    <input class="form-check-input" type="checkbox" role="switch" name="variants[__INDEX__][is_active]" value="1" checked>
                    <span>Enabled</span>
                </label>
                <input type="hidden" name="variants[__INDEX__][track_inventory]" value="0">
                <label class="variant-active-control">
                    <input class="form-check-input" type="checkbox" role="switch" name="variants[__INDEX__][track_inventory]" value="1" checked>
                    <span>Track inventory</span>
                </label>
                <input type="hidden" name="variants[__INDEX__][allow_backorder]" value="0">
                <label class="variant-active-control">
                    <input class="form-check-input" type="checkbox" role="switch" name="variants[__INDEX__][allow_backorder]" value="1">
                    <span>Allow backorder</span>
                </label>
            </div>
            </div>
        </div>
    </template>

    @error('variants')
        <p class="admin-field-error mt-3 mb-0">{{ $message }}</p>
    @enderror
</section>

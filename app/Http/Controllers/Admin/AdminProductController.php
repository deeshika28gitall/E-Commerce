<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\CollectionMenu;
use App\Support\ImageStorage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminProductController extends Controller
{
    private const CATEGORY_PAGE_SLUGS = ['women', 'men', 'new-arrivals', 'offers'];
    private const SIZE_PRESETS = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'Free Size', 'One Size'];
    private const COLOR_PRESETS = [
        'Black', 'White', 'Red', 'Blue', 'Green', 'Yellow', 'Pink', 'Purple', 'Orange', 'Brown',
        'Beige', 'Grey', 'Maroon', 'Navy', 'Gold', 'Silver', 'Cream', 'Peach', 'Mustard', 'Teal', 'Olive',
    ];
    private const LEGACY_COLOR_FILLERS = ['Default', 'Other', 'Unknown'];
    private const PRICE_ADJUSTMENT_PRESETS = ['', '100', '200', '500', '1000', '-100', '-200'];

    public function index()
    {
        return view('admin.products.index', [
            'products' => Product::with('categories')->latest()->paginate(5)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.products.create', [
            'categories' => $this->categoryPageOptions(),
        ]);
    }

    public function show(Product $product)
    {
        $product->load(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);

        return view('admin.products.show', [
            'product' => $product,
        ]);
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', [
            'product' => $product->load(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]),
            'categories' => $this->categoryPageOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'variants' => $this->normalizeVariantInput($request->input('variants', [])),
        ]);

        $validator = Validator::make($request->all(), [
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', 'distinct', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', 'unique:products,slug'],
            'short_description' => ['required', 'string', 'max:255'],
            'long_description' => ['required', 'string'],
            'collection_type' => ['nullable', 'string', 'max:191'],
            'sku' => ['nullable', 'string', 'max:80'],
            'barcode' => ['nullable', 'string', 'max:120'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'track_inventory' => ['nullable', 'boolean'],
            'allow_backorder' => ['nullable', 'boolean'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'badge_text' => ['nullable', 'string', 'max:120'],
            'homepage_sort_order' => ['nullable', 'integer', 'min:0'],
            'show_trending' => ['nullable', 'boolean'],
            'show_new_arrival' => ['nullable', 'boolean'],
            'show_best_seller' => ['nullable', 'boolean'],
            'show_offer' => ['nullable', 'boolean'],
            'show_festive' => ['nullable', 'boolean'],
            'main_image' => ['nullable', 'string'],
            'main_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'main_image_current' => ['nullable', 'string'],
            'main_image_remove' => ['nullable', 'boolean'],
            'gallery_images' => ['nullable', 'string'],
            'gallery_image_files' => ['nullable', 'array'],
            'gallery_image_files.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif'],
            'gallery_images_remove' => ['nullable', 'array'],
            'gallery_images_remove.*' => ['string'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.color_choice' => ['nullable', 'string', 'max:120'],
            'variants.*.color_custom' => ['nullable', 'string', 'max:120'],
            'variants.*.color_name' => ['required', 'string', 'max:120'],
            'variants.*.color_code' => ['nullable', 'string', 'max:20'],
            'variants.*.size_choice' => ['nullable', 'string', 'max:40'],
            'variants.*.size_custom' => ['nullable', 'string', 'max:40'],
            'variants.*.size_label' => ['required', 'string', 'max:40'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0'],
            'variants.*.price_adjustment_choice' => ['nullable', 'string', 'max:20'],
            'variants.*.price_adjustment_custom' => ['nullable', 'numeric'],
            'variants.*.price_adjustment' => ['nullable', 'numeric'],
            'variants.*.sku' => ['nullable', 'string', 'max:80'],
            'variants.*.barcode' => ['nullable', 'string', 'max:120'],
            'variants.*.low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'variants.*.track_inventory' => ['nullable', 'boolean'],
            'variants.*.allow_backorder' => ['nullable', 'boolean'],
            'variants.*.main_image' => ['nullable', 'string'],
            'variants.*.main_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'variants.*.main_image_current' => ['nullable', 'string'],
            'variants.*.main_image_remove' => ['nullable', 'boolean'],
            'variants.*.gallery_images' => ['nullable', 'string'],
            'variants.*.gallery_image_files' => ['nullable', 'array'],
            'variants.*.gallery_image_files.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $this->validateImageInputs($validator, $request);
            $this->validateVariantRows($validator, $request);
        });

        $validated = $validator->validate();
        $categoryIds = $this->sanitizeCategoryIds($validated['categories']);
        $mainImage = $this->resolveMainImage($request, $validated['main_image_current'] ?? null);
        $collectionType = $this->resolveCollectionType($validated['collection_type'] ?? null);

        $galleryImages = $this->resolveGalleryImages($request, $validated['gallery_images'] ?? '');

        DB::transaction(function () use ($validated, $categoryIds, $mainImage, $galleryImages, $request, $collectionType): void {
            $product = Product::create([
                'category_id' => $categoryIds[0],
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'short_description' => $validated['short_description'],
                'long_description' => $validated['long_description'],
                'collection_type' => $collectionType['label'],
                'collection_type_slug' => $collectionType['slug'],
                'sku' => $this->normalizeNullableString($validated['sku'] ?? null),
                'barcode' => $this->normalizeNullableString($validated['barcode'] ?? null),
                'price' => $validated['price'],
                'sale_price' => $validated['sale_price'] ?? null,
                'stock' => 0,
                'stock_quantity' => 0,
                'low_stock_threshold' => max(0, (int) ($validated['low_stock_threshold'] ?? 5)),
                'track_inventory' => $request->boolean('track_inventory', true),
                'allow_backorder' => $request->boolean('allow_backorder'),
                'badge_text' => $validated['badge_text'] ?? null,
                'homepage_sort_order' => $validated['homepage_sort_order'] ?? null,
                'show_trending' => $request->boolean('show_trending'),
                'show_new_arrival' => $request->boolean('show_new_arrival'),
                'show_best_seller' => $request->boolean('show_best_seller'),
                'show_offer' => $request->boolean('show_offer'),
                'show_festive' => $request->boolean('show_festive'),
                'main_image' => $mainImage,
                'gallery_images' => $galleryImages,
                'status' => $validated['status'],
            ]);

            $product->categories()->sync($categoryIds);
            $this->syncVariants($product, $validated['variants'], $request);
            $product->refresh()->syncVariantStock();
        });

        return redirect()->route('admin.products.index')->with('admin_success', 'Product created successfully.');
    }

    public function update(Request $request, Product $product)
    {
        $request->merge([
            'variants' => $this->normalizeVariantInput($request->input('variants', [])),
        ]);

        $validator = Validator::make($request->all(), [
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', 'distinct', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', Rule::unique('products', 'slug')->ignore($product->id)],
            'short_description' => ['required', 'string', 'max:255'],
            'long_description' => ['required', 'string'],
            'collection_type' => ['nullable', 'string', 'max:191'],
            'sku' => ['nullable', 'string', 'max:80'],
            'barcode' => ['nullable', 'string', 'max:120'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'track_inventory' => ['nullable', 'boolean'],
            'allow_backorder' => ['nullable', 'boolean'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'badge_text' => ['nullable', 'string', 'max:120'],
            'homepage_sort_order' => ['nullable', 'integer', 'min:0'],
            'show_trending' => ['nullable', 'boolean'],
            'show_new_arrival' => ['nullable', 'boolean'],
            'show_best_seller' => ['nullable', 'boolean'],
            'show_offer' => ['nullable', 'boolean'],
            'show_festive' => ['nullable', 'boolean'],
            'main_image' => ['nullable', 'string'],
            'main_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'main_image_current' => ['nullable', 'string'],
            'main_image_remove' => ['nullable', 'boolean'],
            'gallery_images' => ['nullable', 'string'],
            'gallery_image_files' => ['nullable', 'array'],
            'gallery_image_files.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif'],
            'gallery_images_remove' => ['nullable', 'array'],
            'gallery_images_remove.*' => ['string'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.color_choice' => ['nullable', 'string', 'max:120'],
            'variants.*.color_custom' => ['nullable', 'string', 'max:120'],
            'variants.*.color_name' => ['required', 'string', 'max:120'],
            'variants.*.color_code' => ['nullable', 'string', 'max:20'],
            'variants.*.size_choice' => ['nullable', 'string', 'max:40'],
            'variants.*.size_custom' => ['nullable', 'string', 'max:40'],
            'variants.*.size_label' => ['required', 'string', 'max:40'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0'],
            'variants.*.price_adjustment_choice' => ['nullable', 'string', 'max:20'],
            'variants.*.price_adjustment_custom' => ['nullable', 'numeric'],
            'variants.*.price_adjustment' => ['nullable', 'numeric'],
            'variants.*.sku' => ['nullable', 'string', 'max:80'],
            'variants.*.barcode' => ['nullable', 'string', 'max:120'],
            'variants.*.low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'variants.*.track_inventory' => ['nullable', 'boolean'],
            'variants.*.allow_backorder' => ['nullable', 'boolean'],
            'variants.*.main_image' => ['nullable', 'string'],
            'variants.*.main_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'variants.*.main_image_current' => ['nullable', 'string'],
            'variants.*.main_image_remove' => ['nullable', 'boolean'],
            'variants.*.gallery_images' => ['nullable', 'string'],
            'variants.*.gallery_image_files' => ['nullable', 'array'],
            'variants.*.gallery_image_files.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validator->after(function ($validator) use ($request, $product): void {
            $this->validateImageInputs($validator, $request);
            $this->validateVariantRows($validator, $request, $product->id);
        });

        $validated = $validator->validate();
        $categoryIds = $this->sanitizeCategoryIds($validated['categories']);
        $mainImage = $this->resolveMainImage($request, $validated['main_image_current'] ?? $product->main_image);
        $collectionType = $this->resolveCollectionType($validated['collection_type'] ?? null);

        $galleryImages = $this->resolveGalleryImages($request, $validated['gallery_images'] ?? '', $product);

        DB::transaction(function () use ($product, $validated, $categoryIds, $mainImage, $galleryImages, $request, $collectionType): void {
            $product->update([
                'category_id' => $categoryIds[0],
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'short_description' => $validated['short_description'],
                'long_description' => $validated['long_description'],
                'collection_type' => $collectionType['label'],
                'collection_type_slug' => $collectionType['slug'],
                'sku' => $this->normalizeNullableString($validated['sku'] ?? null),
                'barcode' => $this->normalizeNullableString($validated['barcode'] ?? null),
                'price' => $validated['price'],
                'sale_price' => $validated['sale_price'] ?? null,
                'stock' => $product->stock,
                'stock_quantity' => $product->stock_quantity,
                'low_stock_threshold' => max(0, (int) ($validated['low_stock_threshold'] ?? $product->low_stock_threshold ?? 5)),
                'track_inventory' => $request->boolean('track_inventory', true),
                'allow_backorder' => $request->boolean('allow_backorder'),
                'badge_text' => $validated['badge_text'] ?? null,
                'homepage_sort_order' => $validated['homepage_sort_order'] ?? null,
                'show_trending' => $request->boolean('show_trending'),
                'show_new_arrival' => $request->boolean('show_new_arrival'),
                'show_best_seller' => $request->boolean('show_best_seller'),
                'show_offer' => $request->boolean('show_offer'),
                'show_festive' => $request->boolean('show_festive'),
                'main_image' => $mainImage,
                'gallery_images' => $galleryImages,
                'status' => $validated['status'],
            ]);

            $product->categories()->sync($categoryIds);
            $this->syncVariants($product, $validated['variants'], $request);
            $product->refresh()->syncVariantStock();
        });

        return redirect()->route('admin.products.index')->with('admin_success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('admin_success', 'Product deleted successfully.');
    }

    private function resolveMainImage(Request $request, ?string $currentValue = null): string
    {
        $currentValue = trim((string) ($currentValue ?? ''));

        if ($request->boolean('main_image_remove')) {
            return '';
        }

        if ($request->hasFile('main_image_file')) {
            return ImageStorage::store(
                $request->file('main_image_file'),
                'products',
                $request->input('slug', $request->input('name', 'product'))
            );
        }

        $mainImage = trim((string) $request->input('main_image', ''));

        if ($mainImage !== '') {
            return $mainImage;
        }

        return $currentValue;
    }

    private function resolveGalleryImages(Request $request, string $galleryImages, ?Product $product = null): array
    {
        $removedImages = collect($request->input('gallery_images_remove', []))
            ->map(fn ($image) => trim((string) $image))
            ->filter()
            ->values();

        $images = collect(preg_split('/\r\n|\r|\n/', $galleryImages))
            ->map(fn ($url) => trim($url))
            ->filter()
            ->reject(fn ($url) => $removedImages->contains($url))
            ->values();

        if ($request->hasFile('gallery_image_files')) {
            foreach ($request->file('gallery_image_files', []) as $file) {
                if (! $file) {
                    continue;
                }

                $images->push(ImageStorage::store(
                    $file,
                    'products',
                    $request->input('slug', $request->input('name', 'product-gallery'))
                ));
            }
        }

        $this->deleteRemovedGalleryImages($removedImages, $images, $product);

        return $images
            ->unique()
            ->values()
            ->all();
    }

    private function deleteRemovedGalleryImages($removedImages, $remainingImages, ?Product $product = null): void
    {
        if (! $product) {
            return;
        }

        $productImages = collect($product->gallery_images ?? []);

        foreach ($removedImages as $removedImage) {
            if (! $productImages->contains($removedImage) || $remainingImages->contains($removedImage)) {
                continue;
            }

            $path = $this->storagePathFromImageReference($removedImage);

            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function validateImageInputs($validator, Request $request): void
    {
        if (! $request->hasFile('main_image_file') && ! $request->boolean('main_image_remove')) {
            $mainImage = trim((string) $request->input('main_image', ''));

            if ($this->isDataUrl($mainImage)) {
                $validator->errors()->add('main_image', 'Please upload the image file instead of pasting a base64 image.');
            } elseif ($mainImage !== '' && strlen($mainImage) > 2048) {
                $validator->errors()->add('main_image', 'The main image URL must not be greater than 2048 characters.');
            } elseif ($mainImage !== '' && filter_var($mainImage, FILTER_VALIDATE_URL) === false) {
                $validator->errors()->add('main_image', 'The main image must be a valid URL.');
            }
        }

        $galleryImages = collect(preg_split('/\r\n|\r|\n/', (string) $request->input('gallery_images', '')))
            ->map(fn ($url) => trim($url))
            ->filter()
            ->values();

        foreach ($galleryImages as $index => $galleryImage) {
            $lineNumber = $index + 1;

            if ($this->isDataUrl($galleryImage)) {
                $validator->errors()->add('gallery_images', "Gallery image line {$lineNumber}: Please upload the image file instead of pasting a base64 image.");
            } elseif (strlen($galleryImage) > 2048) {
                $validator->errors()->add('gallery_images', "Gallery image line {$lineNumber}: The image URL must not be greater than 2048 characters.");
            } elseif (! $this->isValidImageReference($galleryImage)) {
                $validator->errors()->add('gallery_images', "Gallery image line {$lineNumber}: The image must be a valid URL or storage path.");
            }
        }

        foreach ($request->input('variants', []) as $variantIndex => $variant) {
            $rowNumber = ((int) $variantIndex) + 1;
            $mainImage = trim((string) Arr::get($variant, 'main_image', ''));

            if (! $request->hasFile("variants.{$variantIndex}.main_image_file") && ! filter_var(Arr::get($variant, 'main_image_remove'), FILTER_VALIDATE_BOOLEAN)) {
                if ($this->isDataUrl($mainImage)) {
                    $validator->errors()->add("variants.{$variantIndex}.main_image", "Variant row {$rowNumber}: Please upload the image file instead of pasting a base64 image.");
                } elseif ($mainImage !== '' && strlen($mainImage) > 2048) {
                    $validator->errors()->add("variants.{$variantIndex}.main_image", "Variant row {$rowNumber}: The main image URL must not be greater than 2048 characters.");
                } elseif ($mainImage !== '' && ! $this->isValidImageReference($mainImage)) {
                    $validator->errors()->add("variants.{$variantIndex}.main_image", "Variant row {$rowNumber}: The main image must be a valid URL or storage path.");
                }
            }

            $variantGalleryImages = collect(preg_split('/\r\n|\r|\n/', (string) Arr::get($variant, 'gallery_images', '')))
                ->map(fn ($url) => trim($url))
                ->filter()
                ->values();

            foreach ($variantGalleryImages as $imageIndex => $variantGalleryImage) {
                $lineNumber = $imageIndex + 1;

                if ($this->isDataUrl($variantGalleryImage)) {
                    $validator->errors()->add("variants.{$variantIndex}.gallery_images", "Variant row {$rowNumber}, gallery line {$lineNumber}: Please upload the image file instead of pasting a base64 image.");
                } elseif (strlen($variantGalleryImage) > 2048) {
                    $validator->errors()->add("variants.{$variantIndex}.gallery_images", "Variant row {$rowNumber}, gallery line {$lineNumber}: The image URL must not be greater than 2048 characters.");
                } elseif (! $this->isValidImageReference($variantGalleryImage)) {
                    $validator->errors()->add("variants.{$variantIndex}.gallery_images", "Variant row {$rowNumber}, gallery line {$lineNumber}: The image must be a valid URL or storage path.");
                }
            }
        }
    }

    private function isDataUrl(string $value): bool
    {
        return str_starts_with(strtolower(trim($value)), 'data:');
    }

    private function isValidImageReference(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_URL) !== false) {
            return true;
        }

        return str_starts_with($value, '/storage/')
            || str_starts_with($value, 'storage/')
            || str_starts_with($value, 'products/');
    }

    private function storagePathFromImageReference(string $value): ?string
    {
        $value = trim($value);

        if ($value === '' || filter_var($value, FILTER_VALIDATE_URL) !== false) {
            return null;
        }

        if (str_starts_with($value, '/storage/')) {
            return ltrim(substr($value, strlen('/storage/')), '/');
        }

        if (str_starts_with($value, 'storage/')) {
            return ltrim(substr($value, strlen('storage/')), '/');
        }

        if (str_starts_with($value, 'products/')) {
            return $value;
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $categoryIds
     * @return array<int, int>
     */
    private function sanitizeCategoryIds(array $categoryIds): array
    {
        return array_values(array_unique(array_map('intval', $categoryIds)));
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Category>
     */
    private function categoryPageOptions()
    {
        return Category::query()
            ->whereIn('slug', self::CATEGORY_PAGE_SLUGS)
            ->get()
            ->sortBy(fn (Category $category) => array_search($category->slug, self::CATEGORY_PAGE_SLUGS, true))
            ->values();
    }

    private function resolveCollectionType(mixed $value): array
    {
        $label = trim((string) ($value ?? ''));

        if ($label === '') {
            return ['label' => null, 'slug' => null];
        }

        return [
            'label' => $label,
            'slug' => CollectionMenu::normalizeSlug($label),
        ];
    }

    /**
     * @param  \Illuminate\Validation\Validator  $validator
     */
    private function validateVariantRows($validator, Request $request, ?int $productId = null): void
    {
        $variants = collect($request->input('variants', []));

        if ($variants->isEmpty()) {
            $validator->errors()->add('variants', 'Please add at least one color and size variant.');

            return;
        }

        $seenKeys = [];

        foreach ($variants as $index => $variant) {
            $colorName = trim((string) Arr::get($variant, 'color_name', ''));
            $sizeLabel = trim((string) Arr::get($variant, 'size_label', ''));
            $stockQuantity = Arr::get($variant, 'stock_quantity', '');
            $variantId = Arr::get($variant, 'id');
            $isActive = (bool) Arr::get($variant, 'is_active', false);
            $rowNumber = $index + 1;

            if (Arr::get($variant, 'color_choice') === 'Other' && trim((string) Arr::get($variant, 'color_custom', '')) === '') {
                $validator->errors()->add("variants.{$index}.color_custom", "Variant row {$rowNumber} needs a custom color.");
            }

            if (Arr::get($variant, 'size_choice') === 'Other' && trim((string) Arr::get($variant, 'size_custom', '')) === '') {
                $validator->errors()->add("variants.{$index}.size_custom", "Variant row {$rowNumber} needs a custom size.");
            }

            if (Arr::get($variant, 'price_adjustment_choice') === 'Other') {
                $customPrice = Arr::get($variant, 'price_adjustment_custom');

                if ($customPrice !== null && $customPrice !== '' && ! is_numeric($customPrice)) {
                    $validator->errors()->add("variants.{$index}.price_adjustment_custom", "Variant row {$rowNumber} needs a valid custom price adjustment.");
                }
            }

            if ($colorName === '' || $sizeLabel === '') {
                continue;
            }

            $duplicateKey = mb_strtolower($colorName) . '|' . mb_strtolower($sizeLabel);

            if ($isActive && in_array($duplicateKey, $seenKeys, true)) {
                $validator->errors()->add('variants', "Variant row {$rowNumber} duplicates an active color and size combination already used above.");
                continue;
            }

            if ($isActive) {
                $seenKeys[] = $duplicateKey;
            }

            if ($variantId === null || $variantId === '') {
                continue;
            }

            if ($productId && ! ProductVariant::query()->whereKey($variantId)->where('product_id', $productId)->exists()) {
                $validator->errors()->add('variants', "Variant row {$rowNumber} references an invalid product variant.");
            }

            if (! is_numeric($stockQuantity) || (int) $stockQuantity < 0) {
                $validator->errors()->add('variants', "Variant row {$rowNumber} must have a valid stock quantity.");
            }
        }
    }

    /**
     * @param  mixed  $variants
     * @return array<int, array<string, mixed>>
     */
    private function normalizeVariantInput(mixed $variants): array
    {
        if (! is_array($variants)) {
            return [];
        }

        return collect($variants)
            ->map(function ($variant): array {
                $variant = is_array($variant) ? $variant : [];
                $colorChoice = trim((string) Arr::get($variant, 'color_choice', ''));
                $sizeChoice = trim((string) Arr::get($variant, 'size_choice', ''));
                $priceChoice = trim((string) Arr::get($variant, 'price_adjustment_choice', ''));

                $variant['color_name'] = $this->resolveVariantPresetValue(
                    $colorChoice,
                    Arr::get($variant, 'color_custom'),
                    Arr::get($variant, 'color_name'),
                    self::COLOR_PRESETS,
                    self::LEGACY_COLOR_FILLERS
                );

                $variant['size_label'] = $this->resolveVariantPresetValue(
                    $sizeChoice,
                    Arr::get($variant, 'size_custom'),
                    Arr::get($variant, 'size_label'),
                    self::SIZE_PRESETS
                );

                $variant['price_adjustment'] = $this->resolvePriceAdjustmentValue(
                    $priceChoice,
                    Arr::get($variant, 'price_adjustment_custom'),
                    Arr::get($variant, 'price_adjustment')
                );

                return $variant;
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $presets
     */
    private function resolveVariantPresetValue(string $choice, mixed $customValue, mixed $currentValue, array $presets, array $blockedValues = []): string
    {
        if ($choice === 'Other') {
            $customValue = trim((string) ($customValue ?? ''));

            return in_array($customValue, $blockedValues, true) ? '' : $customValue;
        }

        if (in_array($choice, $presets, true)) {
            return $choice;
        }

        $currentValue = trim((string) ($currentValue ?? ''));

        return in_array($currentValue, $blockedValues, true) ? '' : $currentValue;
    }

    private function resolvePriceAdjustmentValue(string $choice, mixed $customValue, mixed $currentValue): ?string
    {
        if ($choice === 'Other') {
            $customValue = trim((string) ($customValue ?? ''));

            return $customValue === '' ? null : $customValue;
        }

        if (in_array($choice, self::PRICE_ADJUSTMENT_PRESETS, true)) {
            return $choice === '' ? null : $choice;
        }

        $currentValue = trim((string) ($currentValue ?? ''));

        return $currentValue === '' ? null : $currentValue;
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     */
    private function syncVariants(Product $product, array $variants, Request $request): void
    {
        $existingVariants = $product->variants()->get()->keyBy('id');
        $keptIds = [];

        foreach (array_values($variants) as $index => $variantData) {
            $variantId = (int) ($variantData['id'] ?? 0);
            $variant = $variantId > 0 && $existingVariants->has($variantId)
                ? $existingVariants->get($variantId)
                : new ProductVariant(['product_id' => $product->id]);

            $variant->fill([
                'product_id' => $product->id,
                'color_name' => trim((string) ($variantData['color_name'] ?? '')),
                'color_code' => $this->normalizeNullableString($variantData['color_code'] ?? null),
                'size_label' => trim((string) ($variantData['size_label'] ?? '')),
                'stock_quantity' => max(0, (int) ($variantData['stock_quantity'] ?? 0)),
                'low_stock_threshold' => max(0, (int) ($variantData['low_stock_threshold'] ?? 5)),
                'track_inventory' => filter_var($variantData['track_inventory'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'allow_backorder' => filter_var($variantData['allow_backorder'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'is_out_of_stock' => ((int) ($variantData['stock_quantity'] ?? 0)) <= 0,
                'price_adjustment' => $this->normalizeNullableNumeric($variantData['price_adjustment'] ?? null),
                'sku' => $this->normalizeNullableString($variantData['sku'] ?? null),
                'barcode' => $this->normalizeNullableString($variantData['barcode'] ?? null),
                'main_image' => $this->resolveVariantMainImage($request, $index, $variantData),
                'gallery_images' => $this->resolveVariantGalleryImages($request, $index, $variantData),
                'is_active' => (bool) ($variantData['is_active'] ?? false),
                'sort_order' => $index,
            ]);

            $variant->save();
            $keptIds[] = $variant->id;
        }

        if ($keptIds !== []) {
            $product->variants()->whereNotIn('id', $keptIds)->delete();
        } else {
            $product->variants()->delete();
        }
    }

    private function resolveVariantMainImage(Request $request, int $index, array $variantData): ?string
    {
        if (filter_var($variantData['main_image_remove'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        if ($request->hasFile("variants.{$index}.main_image_file")) {
            return ImageStorage::store(
                $request->file("variants.{$index}.main_image_file"),
                'products',
                $request->input('slug', $request->input('name', 'variant-main')) . '-' . ($variantData['color_name'] ?? 'variant')
            );
        }

        $mainImage = trim((string) ($variantData['main_image'] ?? ''));

        if ($mainImage !== '') {
            return $mainImage;
        }

        return $this->normalizeNullableString($variantData['main_image_current'] ?? null);
    }

    private function resolveVariantGalleryImages(Request $request, int $index, array $variantData): array
    {
        $images = collect(preg_split('/\r\n|\r|\n/', (string) ($variantData['gallery_images'] ?? '')))
            ->map(fn ($url) => trim($url))
            ->filter()
            ->values();

        if ($request->hasFile("variants.{$index}.gallery_image_files")) {
            foreach ($request->file("variants.{$index}.gallery_image_files", []) as $file) {
                if (! $file) {
                    continue;
                }

                $images->push(ImageStorage::store(
                    $file,
                    'products',
                    $request->input('slug', $request->input('name', 'variant-gallery')) . '-' . ($variantData['color_name'] ?? 'variant')
                ));
            }
        }

        return $images
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function normalizeNullableNumeric(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}

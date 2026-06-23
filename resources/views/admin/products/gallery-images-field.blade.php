@php
    $galleryImagesValue = trim((string) ($galleryImagesValue ?? ''));
    $existingGalleryImages = collect($existingGalleryImages ?? [])
        ->filter()
        ->values();
    $removedGalleryImages = collect(old('gallery_images_remove', []))
        ->map(fn ($image) => (string) $image)
        ->all();
@endphp

<div class="product-gallery-field" data-product-gallery-field>
    <label for="gallery_images">Gallery image URLs</label>
    <textarea
        id="gallery_images"
        name="gallery_images"
        rows="4"
        placeholder="One image URL or storage path per line"
        data-product-gallery-urls
    >{{ $galleryImagesValue }}</textarea>
    <p class="admin-field-help">Paste normal image URLs or upload gallery image files below. Base64 image data is not allowed.</p>
    @error('gallery_images') <p class="admin-field-error">{{ $message }}</p> @enderror

    @if ($existingGalleryImages->isNotEmpty())
        <div class="cms-image-preview-wrap">
            <div class="cms-image-preview-header">
                <span class="cms-image-control-label">Existing gallery images</span>
            </div>
            <div class="d-flex flex-wrap gap-3">
                @foreach ($existingGalleryImages as $image)
                    @php
                        $resolvedImage = \App\Models\Product::resolveImageUrl($image);
                        $isRemoved = in_array((string) $image, $removedGalleryImages, true);
                    @endphp
                    <label class="cms-preview-wrapper product-gallery-existing-preview {{ $isRemoved ? 'is-marked-remove' : '' }}">
                        @if ($resolvedImage)
                            <img src="{{ $resolvedImage }}" alt="Gallery image preview" class="cms-image-preview">
                        @else
                            <span class="admin-product-placeholder">?</span>
                        @endif
                        <span class="product-gallery-remove-option">
                            <input type="checkbox" name="gallery_images_remove[]" value="{{ $image }}" @checked($isRemoved) data-product-gallery-remove>
                            Remove
                        </span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    <div class="cms-image-block">
        <label class="form-label" for="gallery_image_files">Gallery image uploads</label>
        <input
            id="gallery_image_files"
            type="file"
            class="form-control"
            name="gallery_image_files[]"
            accept="image/jpeg,image/png,image/webp,image/gif"
            multiple
            data-product-gallery-files
        >
        <p class="admin-field-help">Select one or more gallery images. They will be appended to the gallery when saved.</p>
        @error('gallery_image_files') <p class="admin-field-error">{{ $message }}</p> @enderror
        @error('gallery_image_files.*') <p class="admin-field-error">{{ $message }}</p> @enderror

        <div class="cms-image-preview-wrap" data-product-gallery-upload-preview-wrap hidden>
            <div class="cms-image-preview-header">
                <span class="cms-image-control-label">Selected gallery uploads</span>
            </div>
            <div class="d-flex flex-wrap gap-3" data-product-gallery-upload-preview></div>
        </div>
    </div>
</div>

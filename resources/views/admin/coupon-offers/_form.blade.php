@php
    $currentImageValue = old('image_current', $offer->image_path ?? '');
    $resolvedImageUrl = \App\Support\CouponOfferImageStorage::url($currentImageValue);
    $isImageVisible = $resolvedImageUrl && old('image_remove', '0') !== '1';
@endphp

<div class="admin-card-body p-4">
    <div class="admin-form-grid">
        <div>
            <label for="coupon-offer-title">Title</label>
            <input id="coupon-offer-title" type="text" name="title" value="{{ old('title', $offer->title) }}" placeholder="Summer savings are live">
            @error('title') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="coupon-offer-coupon-code">Coupon code</label>
            <input id="coupon-offer-coupon-code" type="text" name="coupon_code" value="{{ old('coupon_code', $offer->coupon_code) }}" placeholder="SAVE20">
            @error('coupon_code') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="admin-detail-span-2">
            <label for="coupon-offer-subtitle">Subtitle / description</label>
            <textarea id="coupon-offer-subtitle" name="subtitle" rows="3" placeholder="Short supporting copy for the banner">{{ old('subtitle', $offer->subtitle) }}</textarea>
            @error('subtitle') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="coupon-offer-discount-text">Discount text</label>
            <input id="coupon-offer-discount-text" type="text" name="discount_text" value="{{ old('discount_text', $offer->discount_text) }}" placeholder="Flat 20% off">
            @error('discount_text') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="coupon-offer-button-text">Button text</label>
            <input id="coupon-offer-button-text" type="text" name="button_text" value="{{ old('button_text', $offer->button_text) }}" placeholder="Shop now">
            @error('button_text') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="admin-detail-span-2">
            <label for="coupon-offer-button-link">Button link</label>
            <input id="coupon-offer-button-link" type="text" name="button_link" value="{{ old('button_link', $offer->button_link) }}" placeholder="{{ route('home') }}">
            @error('button_link') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="coupon-offer-start-date">Start date</label>
            <input id="coupon-offer-start-date" type="date" name="start_date" value="{{ old('start_date', optional($offer->start_date)->format('Y-m-d')) }}">
            @error('start_date') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="coupon-offer-end-date">End date</label>
            <input id="coupon-offer-end-date" type="date" name="end_date" value="{{ old('end_date', optional($offer->end_date)->format('Y-m-d')) }}">
            @error('end_date') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="coupon-offer-display-order">Display order</label>
            <input id="coupon-offer-display-order" type="number" min="0" name="display_order" value="{{ old('display_order', $offer->display_order) }}" placeholder="Lower shows first">
            @error('display_order') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label>Publish controls</label>
            <div class="d-flex flex-wrap gap-3 pt-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="coupon-offer-is-active" name="is_active" value="1" @checked(old('is_active', $offer->is_active ?? true))>
                    <label class="form-check-label" for="coupon-offer-is-active">Active</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="coupon-offer-show-on-homepage" name="show_on_homepage" value="1" @checked(old('show_on_homepage', $offer->show_on_homepage ?? false))>
                    <label class="form-check-label" for="coupon-offer-show-on-homepage">Show on homepage slider</label>
                </div>
            </div>
            <p class="admin-field-help">Only active offers with homepage visibility and valid dates appear above the hero section.</p>
        </div>
    </div>

    <div class="coupon-offer-image-field mt-4" data-coupon-offer-image-field>
        <input type="hidden" name="image_current" value="{{ $currentImageValue }}" data-coupon-offer-current-value>
        <input type="hidden" name="image_remove" value="{{ old('image_remove', '0') }}" data-coupon-offer-remove-flag>

        <div class="coupon-offer-image-block">
            <label class="form-label" for="coupon-offer-image-file">Banner image</label>
            <input
                id="coupon-offer-image-file"
                type="file"
                class="form-control"
                name="image_file"
                accept="image/jpeg,image/png,image/webp,image/gif"
                data-coupon-offer-file
            >
            <p class="coupon-offer-image-help">Upload a banner image for the homepage slider. JPG, PNG, WebP, and GIF are supported.</p>
            @error('image_file') <p class="admin-field-error">{{ $message }}</p> @enderror

            <div class="coupon-offer-image-preview-wrap" data-coupon-offer-preview-wrap @unless($isImageVisible) hidden @endunless>
                <div class="coupon-offer-image-preview-header">
                    <span class="cms-image-control-label">Preview</span>
                </div>
                <div class="coupon-offer-image-preview-frame">
                    <img
                        src="{{ $resolvedImageUrl ?? '' }}"
                        alt="Coupon offer banner preview"
                        class="coupon-offer-image-preview"
                        data-coupon-offer-preview
                    >
                    <button type="button" class="coupon-offer-image-remove" data-coupon-offer-preview-remove aria-label="Remove banner image">×</button>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-form-actions mt-4">
        <button type="submit" class="btn btn-brand">{{ $submitLabel ?? 'Save coupon offer' }}</button>
        <a href="{{ route('admin.coupon-offers.index') }}" class="btn btn-outline-dark">Cancel</a>
    </div>
</div>

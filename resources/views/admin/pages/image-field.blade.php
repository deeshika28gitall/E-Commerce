@php
    $inputId = $inputId ?? $sectionKey . '-' . $fieldName;
    $inputErrorKey = $errorKey ?? $fieldName;
    $inputFileErrorKey = $fileErrorKey ?? $fileName;
    $currentValue = trim((string) ($currentValue ?? $value ?? ''));
    $urlValue = trim((string) ($urlValue ?? ''));
    $savedUrl = \App\Support\PageCms::imageUrl($currentValue);
    $savedIsExternal = \Illuminate\Support\Str::startsWith($currentValue, ['http://', 'https://', 'data:image']);
    $savedIsLocal = $currentValue !== '' && ! $savedIsExternal;
    $urlPreviewVisible = $urlValue !== '';
    $uploadPreviewVisible = $savedIsLocal;
    $urlPreviewSrc = $urlPreviewVisible ? $urlValue : null;
    $uploadPreviewSrc = $uploadPreviewVisible ? $savedUrl : null;
@endphp

<div class="cms-image-field" data-cms-image-field data-current-value="{{ $currentValue }}">
    <input type="hidden" name="{{ $currentName }}" value="{{ $currentValue }}" data-cms-current-value>
    <input type="hidden" name="{{ $removeName }}" value="0" data-cms-remove-flag>

    <div class="cms-image-block">
        <label class="form-label" for="{{ $inputId }}-url">{{ $urlLabel ?? ($label . ' URL') }}</label>
        <input
            id="{{ $inputId }}-url"
            type="text"
            class="form-control"
            name="{{ $fieldName }}"
            value="{{ $urlValue }}"
            placeholder="{{ $urlPlaceholder ?? 'Paste an image URL' }}"
            data-cms-image-url
            data-preview-kind="url"
        >

        <div class="cms-image-preview-wrap" data-cms-url-preview-wrap @unless($urlPreviewVisible) hidden @endunless>
            <div class="cms-image-preview-header">
                <span class="cms-image-control-label">{{ $urlPreviewLabel ?? 'URL Preview' }}</span>
            </div>
            <div class="cms-preview-wrapper">
                <img
                    src="{{ $urlPreviewSrc ?? '' }}"
                    alt="{{ $label }} URL preview"
                    class="cms-image-preview"
                    data-cms-url-preview
                >
                <button type="button" class="cms-remove-image" data-cms-url-preview-remove aria-label="Remove URL preview">×</button>
            </div>
        </div>
    </div>

    <div class="cms-image-block">
        <label class="form-label" for="{{ $inputId }}-file">{{ $uploadLabel ?? ($label . ' upload') }}</label>
        <input
            id="{{ $inputId }}-file"
            type="file"
            class="form-control"
            name="{{ $fileName }}"
            accept="image/jpeg,image/png,image/webp,image/gif"
            data-cms-image-file
            data-preview-kind="upload"
        >

        <div class="cms-image-preview-wrap" data-cms-upload-preview-wrap @unless($uploadPreviewVisible) hidden @endunless>
            <div class="cms-image-preview-header">
                <span class="cms-image-control-label">{{ $uploadPreviewLabel ?? 'Upload Preview' }}</span>
            </div>
            <div class="cms-preview-wrapper">
                <img
                    src="{{ $uploadPreviewSrc ?? '' }}"
                    alt="{{ $label }} upload preview"
                    class="cms-image-preview"
                    data-cms-upload-preview
                >
                <button type="button" class="cms-remove-image" data-cms-upload-preview-remove aria-label="Remove upload preview">×</button>
            </div>
        </div>
    </div>

    @if (! empty($help))
        <p class="admin-field-help">{{ $help }}</p>
    @endif

    @error($inputErrorKey)
        <p class="admin-field-error">{{ $message }}</p>
    @enderror
    @error($inputFileErrorKey)
        <p class="admin-field-error">{{ $message }}</p>
    @enderror
</div>

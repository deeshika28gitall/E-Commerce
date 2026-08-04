@extends('layouts.admin')

@section('page_title', $pageLabel)
@section('heading', $pageLabel)
@section('topbar_actions')
    <a class="admin-link-button" href="{{ $previewUrl }}" target="_blank" rel="noopener">Preview page</a>
@endsection

@section('content')
@php
    $openSection = old('section_key', session('cms_open_section'));
    $fieldValue = static function (array $sectionData, string $field, mixed $default = '') {
        return data_get($sectionData, $field, $default);
    };
@endphp

<div class="accordion admin-page-accordion" id="adminPageAccordion">
    @foreach ($sections as $sectionKey => $sectionDefinition)
        @php
            $content = $contents[$sectionKey] ?? null;
            $sectionData = \App\Support\PageCms::section($pageKey, $sectionKey);
            $currentExtraData = old('section_key', $openSection) === $sectionKey
                ? old('extra_data', data_get($sectionData, 'extra_data', []))
                : data_get($sectionData, 'extra_data', []);
            $extraDataGroups = \App\Support\PageCms::extraDataGroups($pageKey, $sectionKey, $currentExtraData);
            $isOpen = $openSection === $sectionKey;
            $isActiveValue = old('section_key', $openSection) === $sectionKey ? old('is_active', $fieldValue($sectionData, 'is_active', true)) : $fieldValue($sectionData, 'is_active', true);
            $fieldVisible = static fn (string $field): bool => \App\Support\PageCms::fieldVisible($pageKey, $sectionKey, $field);
        @endphp

        <div class="accordion-item admin-page-section">
            <h2 class="accordion-header" id="heading-{{ $sectionKey }}">
                <button class="accordion-button {{ $isOpen ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $sectionKey }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="collapse-{{ $sectionKey }}">
                    <span class="me-2">{{ $sectionDefinition['label'] }}</span>
                    <span class="admin-badge {{ ($content?->is_active ?? true) ? 'admin-badge-dark' : '' }}">
                        {{ ($content?->is_active ?? true) ? 'Active' : 'Inactive' }}
                    </span>
                </button>
            </h2>
            <div id="collapse-{{ $sectionKey }}" class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}" aria-labelledby="heading-{{ $sectionKey }}" data-bs-parent="#adminPageAccordion">
                <div class="accordion-body">
                    <form method="POST" action="{{ route('admin.pages.update', [$pageKey, $sectionKey]) }}" class="admin-form admin-page-form" data-cms-save-form data-cms-page-key="{{ $pageKey }}" data-cms-section-key="{{ $sectionKey }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="section_key" value="{{ $sectionKey }}">
                        <input type="hidden" name="cms_page" value="{{ $currentPage }}">

                        <div class="admin-form-grid">
                            <div>
                                <label for="{{ $sectionKey }}-title">Section title</label>
                                <input id="{{ $sectionKey }}-title" type="text" name="title" value="{{ old('section_key', $openSection) === $sectionKey ? old('title', $fieldValue($sectionData, 'title')) : $fieldValue($sectionData, 'title') }}">
                                @error('title')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                            @if ($fieldVisible('badge_text'))
                                <div>
                                    <label for="{{ $sectionKey }}-badge">Badge text</label>
                                    <input id="{{ $sectionKey }}-badge" type="text" name="badge_text" value="{{ old('section_key', $openSection) === $sectionKey ? old('badge_text', $fieldValue($sectionData, 'badge_text')) : $fieldValue($sectionData, 'badge_text') }}">
                                    @error('badge_text')
                                        <p class="admin-field-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            <div>
                                <label for="{{ $sectionKey }}-short">Short description</label>
                                <textarea id="{{ $sectionKey }}-short" name="short_description" rows="3">{{ old('section_key', $openSection) === $sectionKey ? old('short_description', $fieldValue($sectionData, 'short_description')) : $fieldValue($sectionData, 'short_description') }}</textarea>
                                @error('short_description')
                                    <p class="admin-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                            @if ($fieldVisible('long_description'))
                                <div>
                                    <label for="{{ $sectionKey }}-long">Long description</label>
                                    <textarea id="{{ $sectionKey }}-long" name="long_description" rows="3">{{ old('section_key', $openSection) === $sectionKey ? old('long_description', $fieldValue($sectionData, 'long_description')) : $fieldValue($sectionData, 'long_description') }}</textarea>
                                    @error('long_description')
                                        <p class="admin-field-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            @if ($fieldVisible('button_text'))
                                <div>
                                    <label for="{{ $sectionKey }}-button-text">Button text</label>
                                    <input id="{{ $sectionKey }}-button-text" type="text" name="button_text" value="{{ old('section_key', $openSection) === $sectionKey ? old('button_text', $fieldValue($sectionData, 'button_text')) : $fieldValue($sectionData, 'button_text') }}">
                                </div>
                            @endif
                            @if ($fieldVisible('button_link'))
                                <div>
                                    <label for="{{ $sectionKey }}-button-link">Button link</label>
                                    <input id="{{ $sectionKey }}-button-link" type="text" name="button_link" value="{{ old('section_key', $openSection) === $sectionKey ? old('button_link', $fieldValue($sectionData, 'button_link')) : $fieldValue($sectionData, 'button_link') }}">
                                </div>
                            @endif

                            @if ($fieldVisible('image_url'))
                                @include('admin.pages.image-field', [
                                    'sectionKey' => $sectionKey,
                                    'label' => 'Image',
                                    'fieldName' => 'image_url',
                                    'fileName' => 'image_url_file',
                                    'currentName' => 'image_url_current',
                                    'removeName' => 'image_url_remove',
                                    'inputId' => $sectionKey . '-image',
                                    'currentValue' => $fieldValue($sectionData, 'image_url'),
                                    'urlValue' => old('section_key', $openSection) === $sectionKey ? old('image_url', \Illuminate\Support\Str::startsWith((string) $fieldValue($sectionData, 'image_url'), ['http://', 'https://']) ? $fieldValue($sectionData, 'image_url') : '') : (\Illuminate\Support\Str::startsWith((string) $fieldValue($sectionData, 'image_url'), ['http://', 'https://']) ? $fieldValue($sectionData, 'image_url') : ''),
                                    'urlLabel' => ($pageKey === 'footer' && $sectionKey === 'brand') ? 'Developer Branding Image URL' : null,
                                    'uploadLabel' => ($pageKey === 'footer' && $sectionKey === 'brand') ? 'Developer Branding Image Upload' : null,
                                    'urlPreviewLabel' => ($pageKey === 'footer' && $sectionKey === 'brand') ? 'Developer Branding Preview' : null,
                                    'uploadPreviewLabel' => ($pageKey === 'footer' && $sectionKey === 'brand') ? 'Developer Branding Preview' : null,
                                    'urlPlaceholder' => ($pageKey === 'footer' && $sectionKey === 'brand') ? 'Paste developer branding image URL' : null,
                                ])
                            @endif
                            @if ($fieldVisible('background_image_url'))
                                @include('admin.pages.image-field', [
                                    'sectionKey' => $sectionKey,
                                    'label' => 'Background image',
                                    'fieldName' => 'background_image_url',
                                    'fileName' => 'background_image_url_file',
                                    'currentName' => 'background_image_url_current',
                                    'removeName' => 'background_image_url_remove',
                                    'inputId' => $sectionKey . '-bg-image',
                                    'currentValue' => $fieldValue($sectionData, 'background_image_url'),
                                    'urlValue' => old('section_key', $openSection) === $sectionKey ? old('background_image_url', \Illuminate\Support\Str::startsWith((string) $fieldValue($sectionData, 'background_image_url'), ['http://', 'https://']) ? $fieldValue($sectionData, 'background_image_url') : '') : (\Illuminate\Support\Str::startsWith((string) $fieldValue($sectionData, 'background_image_url'), ['http://', 'https://']) ? $fieldValue($sectionData, 'background_image_url') : ''),
                                ])
                            @endif

                            @if ($fieldVisible('stats_number'))
                                <div>
                                    <label for="{{ $sectionKey }}-stats-number">Stats number</label>
                                    <input id="{{ $sectionKey }}-stats-number" type="text" name="stats_number" value="{{ old('section_key', $openSection) === $sectionKey ? old('stats_number', $fieldValue($sectionData, 'stats_number')) : $fieldValue($sectionData, 'stats_number') }}">
                                </div>
                            @endif
                            @if ($fieldVisible('stats_label'))
                                <div>
                                    <label for="{{ $sectionKey }}-stats-label">Stats label</label>
                                    <input id="{{ $sectionKey }}-stats-label" type="text" name="stats_label" value="{{ old('section_key', $openSection) === $sectionKey ? old('stats_label', $fieldValue($sectionData, 'stats_label')) : $fieldValue($sectionData, 'stats_label') }}">
                                </div>
                            @endif

                            <div>
                                <label for="{{ $sectionKey }}-meta-title">SEO title</label>
                                <input id="{{ $sectionKey }}-meta-title" type="text" name="meta_title" value="{{ old('section_key', $openSection) === $sectionKey ? old('meta_title', $fieldValue($sectionData, 'meta_title')) : $fieldValue($sectionData, 'meta_title') }}">
                            </div>
                            <div>
                                <label for="{{ $sectionKey }}-meta-description">SEO description</label>
                                <input id="{{ $sectionKey }}-meta-description" type="text" name="meta_description" value="{{ old('section_key', $openSection) === $sectionKey ? old('meta_description', $fieldValue($sectionData, 'meta_description')) : $fieldValue($sectionData, 'meta_description') }}">
                            </div>

                            <div>
                                <label for="{{ $sectionKey }}-meta-keywords">SEO keywords</label>
                                <input id="{{ $sectionKey }}-meta-keywords" type="text" name="meta_keywords" value="{{ old('section_key', $openSection) === $sectionKey ? old('meta_keywords', $fieldValue($sectionData, 'meta_keywords')) : $fieldValue($sectionData, 'meta_keywords') }}">
                            </div>
                            @if ($fieldVisible('display_order'))
                                <div>
                                    <label for="{{ $sectionKey }}-order">Display order</label>
                                    <input id="{{ $sectionKey }}-order" type="number" min="0" name="display_order" value="{{ old('section_key', $openSection) === $sectionKey ? old('display_order', $fieldValue($sectionData, 'display_order', 0)) : $fieldValue($sectionData, 'display_order', 0) }}">
                                </div>
                            @endif

                            @if ($fieldVisible('is_active'))
                                <div>
                                    <label for="{{ $sectionKey }}-active">Status</label>
                                    <select id="{{ $sectionKey }}-active" name="is_active">
                                        <option value="1" @selected((string) $isActiveValue === '1')>Active</option>
                                        <option value="0" @selected((string) $isActiveValue === '0')>Inactive</option>
                                    </select>
                                </div>
                            @endif
                        </div>

                        @if (! empty($extraDataGroups))
                            <div class="admin-extra-editor mt-4">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                    <div>
                                        <label class="form-label mb-1">Extra data</label>
                                    </div>
                                </div>
                                <input type="hidden" name="extra_data_present" value="1">

                                <div class="d-grid gap-3">
                                    @foreach ($extraDataGroups as $group)
                                        @include('admin.pages.extra-data-group', [
                                            'group' => $group,
                                            'sectionKey' => $sectionKey,
                                        ])
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="admin-form-actions mt-3">
                            <button type="submit">Save section</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>

@if ($sections->hasPages())
    <div class="admin-pagination mt-3">
        {{ $sections->links('pagination::bootstrap-5') }}
    </div>
@endif
@endsection

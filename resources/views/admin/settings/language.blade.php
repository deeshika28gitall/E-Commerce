@extends('layouts.admin')

@section('page_title', 'Language Settings')
@section('heading', 'Language settings')

@section('content')
@php
    $enabledLanguages = old('available_languages', $setting->available_languages ?: array_keys($languages));
    $enabledLanguages = collect($enabledLanguages)->map(fn ($code) => strtoupper((string) $code))->all();
    $defaultLanguage = old('default_language', $setting->default_language ?: 'EN');
    $translationProvider = old('translation_provider', $setting->translation_provider ?: 'disabled');
    $sourceLanguage = old('translation_source_language', $setting->translation_source_language ?: 'en');
    $targetLanguage = old('translation_target_language', $setting->translation_target_language ?: 'hi');
    $testSourceLanguage = old('source_language', $sourceLanguage);
    $testTargetLanguage = old('target_language', $targetLanguage);
@endphp

<form class="admin-form language-settings-form" action="{{ route('admin.settings.language.update') }}" method="POST">
    @csrf
    @method('PUT')

    <section class="admin-card admin-form-card admin-form-card--wide language-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Navbar Language Display</h2>
            </div>
        </div>

        <div class="language-settings-grid language-settings-grid--three">
            <div class="payment-field">
                <label for="language-selector-enabled">Language Selector</label>
                <select id="language-selector-enabled" name="is_enabled">
                    <option value="1" @selected((string) old('is_enabled', (int) ($setting->is_enabled ?? true)) === '1')>Enabled</option>
                    <option value="0" @selected((string) old('is_enabled', (int) ($setting->is_enabled ?? true)) === '0')>Disabled</option>
                </select>
                @error('is_enabled') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="country-label">Country / Region Label</label>
                <input id="country-label" name="country_label" value="{{ old('country_label', $setting->country_label ?: 'IN') }}" maxlength="12">
                @error('country_label') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="default-language">Default Language</label>
                <select id="default-language" name="default_language">
                    @foreach ($languages as $code => $language)
                        <option value="{{ $code }}" @selected($defaultLanguage === $code)>{{ $language['label'] }} - {{ $code }}</option>
                    @endforeach
                </select>
                @error('default_language') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide language-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Supported Languages</h2>
            </div>
        </div>

        <div class="language-option-grid">
            @foreach ($languages as $code => $language)
                <label class="language-option-card">
                    <input class="language-option-checkbox" type="checkbox" name="available_languages[]" value="{{ $code }}" @checked(in_array($code, $enabledLanguages, true))>
                    <span>
                        <strong>{{ $language['label'] }}</strong>
                        <small>{{ $code }} · {{ $language['native'] }}</small>
                    </span>
                </label>
            @endforeach
        </div>

        @error('available_languages') <p class="admin-field-error mt-3">{{ $message }}</p> @enderror
        @error('available_languages.*') <p class="admin-field-error mt-3">{{ $message }}</p> @enderror
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide language-settings-card language-settings-card--compact">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Translation API</h2>
            </div>
        </div>

        <div class="language-settings-grid">
            <div class="payment-field">
                <label for="translation-provider">Translation Provider</label>
                <select id="translation-provider" name="translation_provider">
                    @foreach ($providers as $key => $label)
                        <option value="{{ $key }}" @selected($translationProvider === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('translation_provider') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="translation-api-key">API Key</label>
                <input id="translation-api-key" type="password" name="translation_api_key" value="" placeholder="{{ $setting->maskedApiKey() ? 'Saved key: ' . $setting->maskedApiKey() : 'Enter API key' }}" autocomplete="new-password">
                @error('translation_api_key') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="translation-api-secret">API Secret / Auth Token</label>
                <input id="translation-api-secret" type="password" name="translation_api_secret" value="" placeholder="{{ $setting->maskedApiSecret() ? 'Saved secret: ' . $setting->maskedApiSecret() : 'Optional' }}" autocomplete="new-password">
                @error('translation_api_secret') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="translation-api-endpoint">API Endpoint</label>
                <input id="translation-api-endpoint" type="url" name="translation_api_endpoint" value="{{ old('translation_api_endpoint', $setting->translation_api_endpoint) }}" placeholder="Optional provider endpoint">
                @error('translation_api_endpoint') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="translation-source-language">Default Source Language</label>
                <select id="translation-source-language" name="translation_source_language">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}" @selected($sourceLanguage === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('translation_source_language') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="translation-target-language">Default Target Language</label>
                <select id="translation-target-language" name="translation_target_language">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}" @selected($targetLanguage === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('translation_target_language') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <label class="language-toggle-card">
                <input class="admin-toggle-switch" type="checkbox" role="switch" name="auto_translate_enabled" value="1" @checked(old('auto_translate_enabled', $setting->auto_translate_enabled))>
                <span>
                    <strong>Auto Translate Enabled</strong>
                </span>
            </label>

            <label class="language-toggle-card">
                <input class="admin-toggle-switch" type="checkbox" role="switch" name="cache_translations" value="1" @checked(old('cache_translations', $setting->cache_translations ?? true))>
                <span>
                    <strong>Cache Translations</strong>
                </span>
            </label>
        </div>
    </section>

    <div class="admin-card payment-settings-footer">
        <button type="submit">Save language settings</button>
    </div>
</form>

<form class="admin-form language-settings-form language-test-form" action="{{ route('admin.settings.language.test') }}" method="POST">
    @csrf
    <section class="admin-card admin-form-card admin-form-card--wide language-settings-card language-settings-card--compact">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Test Translation</h2>
            </div>
        </div>

        <div class="language-settings-grid">
            <div class="payment-field language-field-span-2">
                <label for="source-text">Source Text</label>
                <textarea id="source-text" name="source_text" rows="3" required>{{ old('source_text') }}</textarea>
                @error('source_text') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="source-language">Source Language</label>
                <select id="source-language" name="source_language">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}" @selected($testSourceLanguage === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('source_language') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="target-language">Target Language</label>
                <select id="target-language" name="target_language">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}" @selected($testTargetLanguage === $code)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('target_language') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        @if (session('translation_test_output'))
            <div class="translation-test-output">
                <strong>Translation Result</strong>
                <p>{{ session('translation_test_output') }}</p>
            </div>
        @endif
    </section>

    <div class="admin-card payment-settings-footer language-test-footer">
        <button type="submit">Test Translation</button>
    </div>
</form>
@endsection

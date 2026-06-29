<?php

namespace App\Services\Translation;

use App\Models\ContentTranslation;
use App\Models\LanguageSetting;
use App\Models\PageContent;
use App\Services\Translation\Contracts\TranslationProvider;
use App\Services\Translation\Providers\AzureTranslateProvider;
use App\Services\Translation\Providers\DeepLTranslateProvider;
use App\Services\Translation\Providers\GoogleTranslateProvider;
use App\Services\Translation\Providers\LibreTranslateProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class TranslationService
{
    protected const MOCK_PREFIX_PATTERN = '/^\[(HI|TA|TE|KN|ML|BN|MR)\]\s*/i';

    public function __construct(
        protected ?TranslationProvider $provider = null,
    ) {
    }

    public function translateModelField(Model $model, string $field, ?string $locale = null): mixed
    {
        $locale = $this->normalizeLocale($locale);
        $original = $this->originalModelValue($model, $field);

        if ($locale === 'en' || ! $this->shouldTranslate($original, $field)) {
            return $original;
        }

        if (! is_string($original)) {
            return $original;
        }

        $cached = $this->cachedTranslation($model, $field, $locale);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $translated = $this->translateText($original, $locale, [
            'type' => $model::class,
            'field' => $field,
        ]);

        $translated = $this->sanitizeTranslatedText($translated);

        if (! is_string($translated) || trim($translated) === '' || $translated === $original) {
            return $original;
        }

        $this->storeTranslation($model, $field, $locale, $translated);

        return $translated;
    }

    public function translateText(string $text, string $locale, array $context = []): ?string
    {
        $text = trim($text);

        if ($text === '' || $locale === 'en' || ! $this->shouldTranslate($text, $context['field'] ?? null)) {
            return $text;
        }

        if ($this->provider === null) {
            return null;
        }

        try {
            return $this->sanitizeTranslatedText($this->provider->translate($text, $locale, $context));
        } catch (\Throwable) {
            return null;
        }
    }

    public function translate(string $text, ?string $sourceLocale = null, ?string $targetLocale = null): string
    {
        $original = trim($text);

        if ($original === '') {
            return $text;
        }

        $setting = $this->languageSetting();
        $providerName = strtolower((string) ($setting->translation_provider ?: 'disabled'));
        $sourceLocale = $this->normalizeLocale($sourceLocale ?: $setting->translation_source_language ?: 'en');
        $targetLocale = $this->normalizeLocale($targetLocale ?: $setting->translation_target_language ?: 'en');

        if ($providerName === 'disabled' || $sourceLocale === $targetLocale) {
            return $text;
        }

        $hash = hash('sha256', $original);

        if ($setting->cache_translations) {
            $cached = $this->cachedTextTranslation($hash, $sourceLocale, $targetLocale);

            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        try {
            $provider = $this->adminProvider($providerName);

            if (! $provider) {
                return $text;
            }

            $translated = $provider->translate($original, $targetLocale, [
                'source_locale' => $sourceLocale,
                'api_key' => $setting->translation_api_key,
                'api_secret' => $setting->translation_api_secret,
                'endpoint' => $setting->translation_api_endpoint,
            ]);

            $translated = $this->sanitizeTranslatedText($translated);

            if (! is_string($translated) || $translated === '') {
                return $text;
            }

            if ($setting->cache_translations) {
                $this->storeTextTranslation($hash, $original, $sourceLocale, $targetLocale, $translated, $providerName);
            }

            return $translated;
        } catch (Throwable $exception) {
            Log::warning('Translation failed.', [
                'provider' => $providerName,
                'source_locale' => $sourceLocale,
                'target_locale' => $targetLocale,
                'exception' => $exception::class,
            ]);

            return $text;
        }
    }

    public function cachedModelTranslation(Model $model, string $field, string $locale): ?string
    {
        $locale = $this->normalizeLocale($locale);

        $value = ContentTranslation::query()
            ->where('translatable_type', $model::class)
            ->where('translatable_id', $model->getKey())
            ->where('locale', $locale)
            ->where('field', $field)
            ->value('value');

        return is_string($value) ? $this->sanitizeTranslatedText($value) : null;
    }

    public function storeTranslation(Model $model, string $field, string $locale, string $value): void
    {
        if (! $model->getKey()) {
            return;
        }

        ContentTranslation::query()->updateOrCreate(
            [
                'translatable_type' => $model::class,
                'translatable_id' => $model->getKey(),
                'locale' => $this->normalizeLocale($locale),
                'field' => $field,
            ],
            [
                'value' => $this->sanitizeTranslatedText($value) ?? $value,
            ]
        );
    }

    public function translatePageContentValue(PageContent $record, string $field, ?string $locale = null): mixed
    {
        return $this->translateModelField($record, $field, $locale);
    }

    protected function cachedTranslation(Model $model, string $field, string $locale): ?string
    {
        return $this->cachedModelTranslation($model, $field, $locale);
    }

    protected function originalModelValue(Model $model, string $field): mixed
    {
        if (array_key_exists($field, $model->getAttributes())) {
            return $model->getRawOriginal($field);
        }

        return data_get($model->getAttributes(), $field, $model->getRawOriginal($field));
    }

    protected function shouldTranslate(mixed $value, ?string $field = null): bool
    {
        if (! is_string($value) || trim($value) === '') {
            return false;
        }

        $field = strtolower((string) $field);

        if (Str::contains($field, ['slug', 'url', 'link', 'image', 'coupon_code', 'sku', 'price', 'amount', 'email'])) {
            return false;
        }

        if (preg_match('/^(https?:\/\/|\/|data:|mailto:)/i', $value)) {
            return false;
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (preg_match('/^\d+([.,]\d+)?$/', $value)) {
            return false;
        }

        return true;
    }

    protected function normalizeLocale(?string $locale): string
    {
        $locale = strtolower(trim((string) ($locale ?: 'en')));

        return in_array($locale, ['en', 'hi', 'ta', 'te', 'kn', 'ml', 'bn', 'mr'], true) ? $locale : 'en';
    }

    protected function sanitizeTranslatedText(mixed $text): ?string
    {
        if (! is_string($text)) {
            return null;
        }

        $text = trim($text);

        if ($text === '') {
            return null;
        }

        return preg_replace(self::MOCK_PREFIX_PATTERN, '', $text) ?: $text;
    }

    private function languageSetting(): LanguageSetting
    {
        return LanguageSetting::query()->latest('id')->first() ?: new LanguageSetting([
            'translation_provider' => 'disabled',
            'translation_source_language' => 'en',
            'translation_target_language' => 'hi',
            'cache_translations' => true,
        ]);
    }

    private function adminProvider(string $provider): ?TranslationProvider
    {
        return match ($provider) {
            'google' => app(GoogleTranslateProvider::class),
            'deepl' => app(DeepLTranslateProvider::class),
            'libretranslate' => app(LibreTranslateProvider::class),
            'azure' => app(AzureTranslateProvider::class),
            default => null,
        };
    }

    private function cachedTextTranslation(string $hash, string $sourceLocale, string $targetLocale): ?string
    {
        return ContentTranslation::query()
            ->where('source_text_hash', $hash)
            ->where('source_locale', $sourceLocale)
            ->where('target_locale', $targetLocale)
            ->value('translated_text');
    }

    private function storeTextTranslation(string $hash, string $sourceText, string $sourceLocale, string $targetLocale, string $translatedText, string $provider): void
    {
        ContentTranslation::query()->updateOrCreate(
            [
                'translatable_type' => 'text',
                'translatable_id' => 0,
                'locale' => $targetLocale,
                'field' => $hash,
            ],
            [
                'source_text_hash' => $hash,
                'source_locale' => $sourceLocale,
                'target_locale' => $targetLocale,
                'value' => $translatedText,
                'translated_text' => $translatedText,
                'provider' => $provider,
                'last_translated_at' => now(),
            ]
        );
    }
}

<?php

namespace App\Services\Translation;

use App\Models\ContentTranslation;
use App\Models\PageContent;
use App\Services\Translation\Contracts\TranslationProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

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
}

<?php

namespace App\Models\Concerns;

use App\Services\Translation\TranslationService;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\App;

trait Translatable
{
    public function translations(): MorphMany
    {
        return $this->morphMany(ContentTranslation::class, 'translatable');
    }

    public function translated(string $field, ?string $locale = null): mixed
    {
        $locale = $this->normalizeLocale($locale ?? App::getLocale());

        if ($locale === 'en') {
            return $this->originalValue($field);
        }

        return app(TranslationService::class)->translateModelField($this, $field, $locale);
    }

    public function translate(string $field, ?string $locale = null): mixed
    {
        return $this->translated($field, $locale);
    }

    public function setTranslationValue(string $field, string $locale, mixed $value): void
    {
        $locale = $this->normalizeLocale($locale);
        $storedValue = match (true) {
            is_array($value), is_object($value) => json_encode($value),
            $value === null => null,
            default => (string) $value,
        };

        $this->translations()->updateOrCreate(
            [
                'locale' => $locale,
                'field' => $field,
            ],
            [
                'value' => $storedValue,
            ]
        );
    }

    public function syncTranslations(array $translationsByLocale, array $fields): void
    {
        foreach ($translationsByLocale as $locale => $translations) {
            if (! is_array($translations)) {
                continue;
            }

            foreach ($fields as $field) {
                if (! array_key_exists($field, $translations)) {
                    continue;
                }

                $this->setTranslationValue($field, (string) $locale, $translations[$field]);
            }
        }
    }

    protected function translationValue(string $field, string $locale): mixed
    {
        return app(TranslationService::class)->cachedModelTranslation($this, $field, $locale);
    }

    protected function originalValue(string $field): mixed
    {
        if (str_contains($field, '.')) {
            $value = data_get($this->attributes, $field);

            if ($value !== null) {
                return $value;
            }
        }

        if (array_key_exists($field, $this->attributes)) {
            return $this->attributes[$field];
        }

        return $this->getRawOriginal($field);
    }

    protected function normalizeLocale(string $locale): string
    {
        $locale = strtolower(trim($locale));

        return in_array($locale, ['en', 'hi', 'ta', 'te', 'kn', 'ml', 'bn', 'mr'], true) ? $locale : 'en';
    }

    public function translatedArray(array $values, string $prefix = '', ?string $locale = null): array
    {
        $locale = $this->normalizeLocale($locale ?? App::getLocale());

        $translated = [];

        foreach ($values as $key => $value) {
            $field = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                $translated[$key] = $this->translatedArray($value, $field, $locale);
                continue;
            }

            $resolved = $this->translated($field, $locale);

            $translated[$key] = $resolved ?? $value;
        }

        return $translated;
    }
}

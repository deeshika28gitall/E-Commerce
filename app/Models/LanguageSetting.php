<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LanguageSetting extends Model
{
    protected $fillable = [
        'is_enabled',
        'country_label',
        'default_language',
        'available_languages',
        'translation_provider',
        'translation_api_key',
        'translation_api_secret',
        'translation_api_endpoint',
        'translation_source_language',
        'translation_target_language',
        'auto_translate_enabled',
        'cache_translations',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'available_languages' => 'array',
            'translation_api_key' => 'encrypted',
            'translation_api_secret' => 'encrypted',
            'auto_translate_enabled' => 'boolean',
            'cache_translations' => 'boolean',
        ];
    }

    public function maskedApiKey(): string
    {
        return $this->maskSecret($this->translation_api_key);
    }

    public function maskedApiSecret(): string
    {
        return $this->maskSecret($this->translation_api_secret);
    }

    private function maskSecret(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        return str_repeat('*', max(8, min(16, strlen($value))));
    }
}

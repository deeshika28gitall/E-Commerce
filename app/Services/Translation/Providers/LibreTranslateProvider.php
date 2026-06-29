<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\TranslationProvider;
use Illuminate\Support\Facades\Http;

class LibreTranslateProvider implements TranslationProvider
{
    public function translate(string $text, string $locale, array $context = []): ?string
    {
        $endpoint = trim((string) ($context['endpoint'] ?? 'https://libretranslate.com/translate'));

        if (trim($text) === '' || $endpoint === '') {
            return null;
        }

        $response = Http::asJson()
            ->timeout(10)
            ->post($endpoint, [
                'q' => $text,
                'source' => strtolower((string) ($context['source_locale'] ?? 'en')),
                'target' => strtolower($locale),
                'format' => 'text',
                'api_key' => trim((string) ($context['api_key'] ?? '')),
            ]);

        return $response->successful()
            ? data_get($response->json(), 'translatedText')
            : null;
    }
}

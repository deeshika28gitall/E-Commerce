<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\TranslationProvider;
use Illuminate\Support\Facades\Http;

class DeepLTranslateProvider implements TranslationProvider
{
    public function translate(string $text, string $locale, array $context = []): ?string
    {
        $apiKey = trim((string) ($context['api_key'] ?? ''));
        $endpoint = trim((string) ($context['endpoint'] ?? 'https://api-free.deepl.com/v2/translate'));

        if (trim($text) === '' || $apiKey === '' || $endpoint === '') {
            return null;
        }

        $response = Http::asForm()
            ->withHeaders(['Authorization' => 'DeepL-Auth-Key ' . $apiKey])
            ->timeout(10)
            ->post($endpoint, [
                'text' => $text,
                'source_lang' => strtoupper((string) ($context['source_locale'] ?? 'en')),
                'target_lang' => strtoupper($locale),
            ]);

        return $response->successful()
            ? data_get($response->json(), 'translations.0.text')
            : null;
    }
}

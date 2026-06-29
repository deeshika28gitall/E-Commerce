<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\TranslationProvider;
use Illuminate\Support\Facades\Http;

class GoogleTranslateProvider implements TranslationProvider
{
    public function translate(string $text, string $locale, array $context = []): ?string
    {
        $text = trim($text);

        if ($text === '') {
            return null;
        }

        $apiKey = (string) ($context['api_key'] ?? config('services.translation.google_translate_api_key'));
        $endpoint = (string) ($context['endpoint'] ?? config('services.translation.google_translate_endpoint'));
        $sourceLocale = (string) ($context['source_locale'] ?? 'en');

        if ($apiKey === '' || $endpoint === '') {
            return null;
        }

        $response = Http::asJson()
            ->timeout(10)
            ->post($endpoint . '?key=' . urlencode($apiKey), [
                'q' => $text,
                'target' => $locale,
                'source' => $sourceLocale,
                'format' => 'text',
            ]);

        if (! $response->successful()) {
            return null;
        }

        $translated = data_get($response->json(), 'data.translations.0.translatedText');

        if (! is_string($translated) || trim($translated) === '') {
            return null;
        }

        return html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

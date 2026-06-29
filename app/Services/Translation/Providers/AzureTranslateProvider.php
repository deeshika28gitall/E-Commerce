<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\TranslationProvider;
use Illuminate\Support\Facades\Http;

class AzureTranslateProvider implements TranslationProvider
{
    public function translate(string $text, string $locale, array $context = []): ?string
    {
        $apiKey = trim((string) ($context['api_key'] ?? ''));
        $region = trim((string) ($context['api_secret'] ?? ''));
        $endpoint = rtrim(trim((string) ($context['endpoint'] ?? 'https://api.cognitive.microsofttranslator.com')), '/');

        if (trim($text) === '' || $apiKey === '' || $endpoint === '') {
            return null;
        }

        $headers = [
            'Ocp-Apim-Subscription-Key' => $apiKey,
            'Content-Type' => 'application/json',
        ];

        if ($region !== '') {
            $headers['Ocp-Apim-Subscription-Region'] = $region;
        }

        $response = Http::withHeaders($headers)
            ->timeout(10)
            ->post($endpoint . '/translate?api-version=3.0&from=' . urlencode((string) ($context['source_locale'] ?? 'en')) . '&to=' . urlencode($locale), [
                ['text' => $text],
            ]);

        return $response->successful()
            ? data_get($response->json(), '0.translations.0.text')
            : null;
    }
}

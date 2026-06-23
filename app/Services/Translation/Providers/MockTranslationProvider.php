<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\TranslationProvider;

class MockTranslationProvider implements TranslationProvider
{
    public function translate(string $text, string $locale, array $context = []): ?string
    {
        $text = trim($text);

        if ($text === '') {
            return null;
        }

        return $text;
    }
}

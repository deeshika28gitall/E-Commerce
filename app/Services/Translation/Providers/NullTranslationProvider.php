<?php

namespace App\Services\Translation\Providers;

use App\Services\Translation\Contracts\TranslationProvider;

class NullTranslationProvider implements TranslationProvider
{
    public function translate(string $text, string $locale, array $context = []): ?string
    {
        return null;
    }
}

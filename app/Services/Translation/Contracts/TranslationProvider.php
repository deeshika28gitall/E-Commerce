<?php

namespace App\Services\Translation\Contracts;

interface TranslationProvider
{
    public function translate(string $text, string $locale, array $context = []): ?string;
}

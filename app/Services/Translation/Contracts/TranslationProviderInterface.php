<?php

namespace App\Services\Translation\Contracts;

interface TranslationProviderInterface
{
    public function translate(string $text, string $locale, array $context = []): ?string;
}

<?php

namespace App\Services\Shipping;

class XpressbeesProvider extends AbstractPlaceholderProvider
{
    public function provider(): string
    {
        return 'xpressbees';
    }
}

<?php

namespace App\Services\Shipping;

class DelhiveryProvider extends AbstractPlaceholderProvider
{
    public function provider(): string
    {
        return 'delhivery';
    }
}

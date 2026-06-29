<?php

namespace App\Services\Shipping;

class ShiprocketProvider extends AbstractPlaceholderProvider
{
    public function provider(): string
    {
        return 'shiprocket';
    }
}

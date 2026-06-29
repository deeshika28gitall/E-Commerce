<?php

namespace App\Services\Shipping;

class DtdcProvider extends AbstractPlaceholderProvider
{
    public function provider(): string
    {
        return 'dtdc';
    }
}

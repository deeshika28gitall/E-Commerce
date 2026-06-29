<?php

namespace App\Services\Shipping;

use App\Models\CourierIntegration;
use InvalidArgumentException;

class ShippingProviderManager
{
    /**
     * @return array<string, class-string<ShippingProviderInterface>>
     */
    public function providers(): array
    {
        return [
            'shiprocket' => ShiprocketProvider::class,
            'delhivery' => DelhiveryProvider::class,
            'blue_dart' => BlueDartProvider::class,
            'dtdc' => DtdcProvider::class,
            'xpressbees' => XpressbeesProvider::class,
        ];
    }

    public function make(CourierIntegration $integration): ShippingProviderInterface
    {
        $class = $this->providers()[$integration->provider] ?? null;

        if (! $class) {
            throw new InvalidArgumentException('Unsupported courier provider.');
        }

        $provider = app($class);
        $provider->configure($integration);

        return $provider;
    }
}

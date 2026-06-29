<?php

namespace App\Services\Shipping;

use App\Models\CourierIntegration;
use App\Models\Order;
use RuntimeException;

abstract class AbstractPlaceholderProvider implements ShippingProviderInterface
{
    protected ?CourierIntegration $integration = null;

    public function configure(CourierIntegration $integration): void
    {
        $this->integration = $integration;
    }

    public function createShipment(Order $order): array
    {
        throw new RuntimeException($this->provider() . ' shipment API is not implemented yet.');
    }

    public function trackShipment(Order $order): array
    {
        throw new RuntimeException($this->provider() . ' tracking API is not implemented yet.');
    }
}

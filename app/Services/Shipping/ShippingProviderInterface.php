<?php

namespace App\Services\Shipping;

use App\Models\CourierIntegration;
use App\Models\Order;

interface ShippingProviderInterface
{
    public function provider(): string;

    public function configure(CourierIntegration $integration): void;

    /**
     * Placeholder contract for future courier API shipment creation.
     *
     * @return array<string, mixed>
     */
    public function createShipment(Order $order): array;

    /**
     * Placeholder contract for future courier API tracking.
     *
     * @return array<string, mixed>
     */
    public function trackShipment(Order $order): array;
}

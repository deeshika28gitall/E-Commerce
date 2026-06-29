<?php

namespace App\Services\Shipping;

use App\Models\OrderCancellation;

interface OrderCancellationProviderInterface
{
    public function cancelShipment(OrderCancellation $cancellation): array;
}

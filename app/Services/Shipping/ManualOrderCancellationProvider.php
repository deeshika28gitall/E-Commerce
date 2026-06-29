<?php

namespace App\Services\Shipping;

use App\Models\OrderCancellation;

class ManualOrderCancellationProvider implements OrderCancellationProviderInterface
{
    public function cancelShipment(OrderCancellation $cancellation): array
    {
        return [
            'provider' => 'manual',
            'message' => 'Manual cancellation placeholder. No courier API was called.',
            'order_id' => $cancellation->order_id,
            'cancellation_number' => $cancellation->cancellation_number,
        ];
    }
}

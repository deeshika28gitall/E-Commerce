<?php

namespace App\Services\Shipping;

use App\Models\ReturnRequest;

class ManualReturnShippingProvider implements ReturnShippingProviderInterface
{
    public function createReturnPickup(ReturnRequest $returnRequest, array $payload = []): array
    {
        return [
            'provider' => 'manual',
            'shipment_id' => $returnRequest->return_shipment_id ?: 'MANUAL-' . $returnRequest->return_number,
            'message' => 'Manual return pickup placeholder. No courier API was called.',
            'payload' => $payload,
        ];
    }

    public function cancelReturnPickup(ReturnRequest $returnRequest): array
    {
        return [
            'provider' => 'manual',
            'cancelled' => true,
            'message' => 'Manual return pickup cancellation placeholder.',
        ];
    }

    public function getReturnTracking(ReturnRequest $returnRequest): array
    {
        return [
            'provider' => 'manual',
            'tracking_number' => $returnRequest->tracking_number,
            'tracking_url' => $returnRequest->tracking_url,
            'status' => $returnRequest->status,
        ];
    }
}

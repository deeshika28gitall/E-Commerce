<?php

namespace App\Services\Shipping;

use App\Models\ReturnRequest;

interface ReturnShippingProviderInterface
{
    public function createReturnPickup(ReturnRequest $returnRequest, array $payload = []): array;

    public function cancelReturnPickup(ReturnRequest $returnRequest): array;

    public function getReturnTracking(ReturnRequest $returnRequest): array;
}

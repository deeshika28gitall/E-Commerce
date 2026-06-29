<?php

namespace App\Services;

use App\Models\ReturnRequest;

class ReturnRefundService
{
    public function calculate(ReturnRequest $returnRequest): float
    {
        $returnRequest->loadMissing('items');

        return round($returnRequest->items->sum(
            fn ($item) => (float) $item->item_price * (int) $item->quantity
        ), 2);
    }
}

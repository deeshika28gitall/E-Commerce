<?php

namespace App\Services;

use App\Models\InventoryLog;
use App\Models\ReturnRequest;

class ReturnInventoryService
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function handleStatusTransition(ReturnRequest $returnRequest, ?string $oldStatus, string $newStatus): void
    {
        $returnRequest->loadMissing(['items.variant.product', 'items.exchangeVariant.product']);

        if ($oldStatus === $newStatus) {
            return;
        }

        if ($returnRequest->request_type === ReturnRequest::TYPE_RETURN && $newStatus === ReturnRequest::STATUS_QUALITY_CHECKED) {
            foreach ($returnRequest->items as $item) {
                if ($item->variant) {
                    $this->inventory->adjustVariant(
                        $item->variant,
                        InventoryLog::TYPE_RETURN,
                        (int) $item->quantity,
                        'Return quality checked and restocked: ' . $returnRequest->return_number
                    );
                }
            }
        }

        if ($returnRequest->request_type === ReturnRequest::TYPE_EXCHANGE && $newStatus === ReturnRequest::STATUS_EXCHANGE_PROCESSING) {
            foreach ($returnRequest->items as $item) {
                if ($item->exchangeVariant) {
                    $this->inventory->ensureAvailable($item->exchangeVariant, (int) $item->quantity, 'Exchange item');
                    $this->inventory->adjustVariant(
                        $item->exchangeVariant,
                        InventoryLog::TYPE_RESERVATION,
                        (int) $item->quantity,
                        'Exchange replacement stock reserved: ' . $returnRequest->return_number
                    );
                }
            }
        }
    }
}

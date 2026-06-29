<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use Illuminate\Support\Collection;

class ReturnEligibilityService
{
    public const RETURN_WINDOW_DAYS = 7;

    public function orderEligible(Order $order): bool
    {
        if (! $order->isDelivered()) {
            return false;
        }

        $deliveredAt = $order->delivered_at ?: $order->actual_delivery_date ?: $order->updated_at;

        return $deliveredAt && $deliveredAt->copy()->addDays(self::RETURN_WINDOW_DAYS)->endOfDay()->isFuture();
    }

    public function eligibleItems(Order $order): Collection
    {
        $order->loadMissing(['items.returnItems.returnRequest', 'items.product', 'items.variant.product']);

        return $order->items->map(function (OrderItem $item): array {
            $alreadyRequested = $item->returnItems
                ->filter(fn ($returnItem) => ! in_array($returnItem->returnRequest?->status, [
                    ReturnRequest::STATUS_CANCELLED,
                    ReturnRequest::STATUS_REJECTED,
                ], true))
                ->sum('quantity');

            return [
                'item' => $item,
                'available_quantity' => max(0, (int) $item->quantity - (int) $alreadyRequested),
            ];
        })->filter(fn (array $row) => $row['available_quantity'] > 0)->values();
    }

    public function availableQuantity(OrderItem $item): int
    {
        $item->loadMissing('returnItems.returnRequest');

        $alreadyRequested = $item->returnItems
            ->filter(fn ($returnItem) => ! in_array($returnItem->returnRequest?->status, [
                ReturnRequest::STATUS_CANCELLED,
                ReturnRequest::STATUS_REJECTED,
            ], true))
            ->sum('quantity');

        return max(0, (int) $item->quantity - (int) $alreadyRequested);
    }
}

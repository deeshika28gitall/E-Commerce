<?php

namespace App\Services;

use App\Models\Order;

class OrderShippingService
{
    public function recordStatusChange(Order $order, string $status, ?string $notes = null, ?int $adminId = null): void
    {
        $last = $order->shippingHistories()
            ->latest()
            ->first();

        if ($last && $last->status === $status && trim((string) $last->notes) === trim((string) $notes)) {
            return;
        }

        $order->shippingHistories()->create([
            'status' => $status,
            'notes' => $notes,
            'created_by' => $adminId,
        ]);
    }

    public function syncOrderStatus(Order $order, string $shippingStatus): ?string
    {
        return match ($shippingStatus) {
            Order::SHIPPING_PACKED,
            Order::SHIPPING_READY_FOR_PICKUP => Order::STATUS_PACKED,
            Order::SHIPPING_SHIPPED,
            Order::SHIPPING_IN_TRANSIT => Order::STATUS_SHIPPED,
            Order::SHIPPING_OUT_FOR_DELIVERY => Order::STATUS_OUT_FOR_DELIVERY,
            Order::SHIPPING_DELIVERED => Order::STATUS_DELIVERED,
            Order::SHIPPING_CANCELLED => Order::STATUS_CANCELLED,
            default => null,
        };
    }
}

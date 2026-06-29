<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StockReservation;
use Illuminate\Support\Collection;

class StockReservationService
{
    public function reserveCart(Collection $items, ?int $userId, ?string $sessionId, int $minutes = 20): Collection
    {
        return $items->map(function (array $item) use ($userId, $sessionId, $minutes): StockReservation {
            return StockReservation::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'product_id' => $item['product_id'] ?? null,
                'product_variant_id' => $item['variant_id'] ?? null,
                'cart_item_id' => (string) ($item['variant_id'] ?? ''),
                'quantity' => (int) ($item['quantity'] ?? 0),
                'expires_at' => now()->addMinutes($minutes),
                'status' => StockReservation::STATUS_ACTIVE,
            ]);
        });
    }

    public function convertForOrder(Order $order): int
    {
        return StockReservation::query()
            ->where('status', StockReservation::STATUS_ACTIVE)
            ->where(function ($query) use ($order): void {
                $query->where('user_id', $order->user_id)
                    ->orWhere('session_id', session()->getId());
            })
            ->whereIn('product_variant_id', $order->items()->pluck('variant_id')->filter()->all())
            ->update([
                'status' => StockReservation::STATUS_CONVERTED,
                'updated_at' => now(),
            ]);
    }

    public function releaseForOrder(Order $order): int
    {
        return StockReservation::query()
            ->whereIn('status', [StockReservation::STATUS_ACTIVE, StockReservation::STATUS_CONVERTED])
            ->where(function ($query) use ($order): void {
                $query->where('user_id', $order->user_id)
                    ->orWhere('session_id', session()->getId());
            })
            ->whereIn('product_variant_id', $order->items()->pluck('variant_id')->filter()->all())
            ->update([
                'status' => StockReservation::STATUS_RELEASED,
                'updated_at' => now(),
            ]);
    }

    public function releaseExpired(): int
    {
        return StockReservation::query()
            ->where('status', StockReservation::STATUS_ACTIVE)
            ->where('expires_at', '<=', now())
            ->update(['status' => StockReservation::STATUS_EXPIRED]);
    }
}

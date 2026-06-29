<?php

namespace App\Services;

use App\Models\InventoryLog;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function availableStock(ProductVariant $variant): int
    {
        if (! $variant->track_inventory || $variant->allow_backorder) {
            return PHP_INT_MAX;
        }

        return max(0, (int) $variant->stock_quantity);
    }

    public function ensureAvailable(ProductVariant $variant, int $quantity, string $label = 'This item'): void
    {
        if (! $variant->is_active || ! $variant->product || $variant->product->status !== 'active') {
            throw ValidationException::withMessages(['cart' => $label . ' is no longer available.']);
        }

        if ((int) $quantity > $this->availableStock($variant)) {
            throw ValidationException::withMessages([
                'cart' => 'Only ' . max(0, (int) $variant->stock_quantity) . ' item(s) are available for ' . $label . '.',
            ]);
        }
    }

    public function adjustVariant(ProductVariant $variant, string $type, int $quantity, ?string $note = null, ?int $adminId = null, ?Order $order = null, bool $setExact = false): ProductVariant
    {
        return DB::transaction(function () use ($variant, $type, $quantity, $note, $adminId, $order, $setExact): ProductVariant {
            $locked = ProductVariant::query()->with('product')->lockForUpdate()->findOrFail($variant->id);
            $previous = (int) $locked->stock_quantity;
            $newStock = $setExact ? max(0, $quantity) : match ($type) {
                InventoryLog::TYPE_ADD,
                InventoryLog::TYPE_CANCEL,
                InventoryLog::TYPE_RETURN,
                InventoryLog::TYPE_RELEASE => $previous + $quantity,
                default => $previous - $quantity,
            };

            if ($newStock < 0 && ! $locked->allow_backorder) {
                throw ValidationException::withMessages(['quantity' => 'Stock cannot go below zero unless backorder is enabled.']);
            }

            $locked->forceFill([
                'stock_quantity' => max(0, $newStock),
                'is_out_of_stock' => max(0, $newStock) <= 0,
            ])->save();

            InventoryLog::create([
                'product_id' => $locked->product_id,
                'product_variant_id' => $locked->id,
                'order_id' => $order?->id,
                'type' => $type,
                'quantity' => $quantity,
                'previous_stock' => $previous,
                'new_stock' => (int) $locked->stock_quantity,
                'note' => $note,
                'created_by' => $adminId,
            ]);

            $locked->product?->refresh()->syncVariantStock();

            return $locked->refresh();
        });
    }

    public function deductForOrder(Order $order): void
    {
        if ($order->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->stock_deducted) {
                return;
            }

            $lockedOrder->load('items.variant.product');

            foreach ($lockedOrder->items as $item) {
                if ($item->variant) {
                    $this->adjustVariant($item->variant, InventoryLog::TYPE_ORDER, (int) $item->quantity, 'Order stock deduction', null, $lockedOrder);
                }
            }

            $lockedOrder->forceFill([
                'stock_deducted' => true,
                'stock_deducted_at' => now(),
            ])->save();
        });
    }

    public function redeductRestoredOrder(Order $order): void
    {
        if (! $order->stock_deducted || ! $order->stock_restored) {
            return;
        }

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $lockedOrder->stock_deducted || ! $lockedOrder->stock_restored) {
                return;
            }

            $lockedOrder->load('items.variant.product');

            foreach ($lockedOrder->items as $item) {
                if (! $item->variant) {
                    continue;
                }

                $this->ensureAvailable($item->variant, (int) $item->quantity, $item->product_name_snapshot);
                $this->adjustVariant($item->variant, InventoryLog::TYPE_ORDER, (int) $item->quantity, 'Retry payment stock deduction', null, $lockedOrder);
            }

            $lockedOrder->forceFill([
                'stock_restored' => false,
                'stock_restored_at' => null,
                'stock_deducted_at' => now(),
            ])->save();
        });
    }

    public function restoreForOrder(Order $order, string $type = InventoryLog::TYPE_CANCEL): void
    {
        if (! $order->stock_deducted || $order->stock_restored) {
            return;
        }

        DB::transaction(function () use ($order, $type): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $lockedOrder->stock_deducted || $lockedOrder->stock_restored) {
                return;
            }

            $lockedOrder->load('items.variant.product');

            foreach ($lockedOrder->items as $item) {
                if ($item->variant) {
                    $this->adjustVariant($item->variant, $type, (int) $item->quantity, 'Order stock restored', null, $lockedOrder);
                }
            }

            $lockedOrder->forceFill([
                'stock_restored' => true,
                'stock_restored_at' => now(),
            ])->save();
        });
    }
}

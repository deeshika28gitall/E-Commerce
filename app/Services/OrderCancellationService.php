<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderCancellation;
use App\Services\Shipping\OrderCancellationProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCancellationService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly StockReservationService $reservations,
        private readonly OrderNotificationService $notifications,
        private readonly OrderCancellationProviderInterface $shippingProvider,
    ) {
    }

    public function request(Order $order, array $payload, int $customerId): OrderCancellation
    {
        if ((int) $order->user_id !== $customerId) {
            abort(403);
        }

        if (! $order->canBeCancelled()) {
            throw ValidationException::withMessages(['reason' => 'Cancellation is closed for this order.']);
        }

        if ($order->latestCancellation()->whereIn('status', [OrderCancellation::STATUS_REQUESTED, OrderCancellation::STATUS_PENDING_APPROVAL])->exists()) {
            throw ValidationException::withMessages(['reason' => 'A cancellation request is already pending for this order.']);
        }

        return DB::transaction(function () use ($order, $payload, $customerId): OrderCancellation {
            $order = Order::query()->with('items.variant')->lockForUpdate()->findOrFail($order->id);
            $requiresApproval = $order->requiresCancellationApproval();

            $cancellation = OrderCancellation::create([
                'cancellation_number' => $this->generateCancellationNumber(),
                'order_id' => $order->id,
                'user_id' => $customerId,
                'status' => $requiresApproval ? OrderCancellation::STATUS_PENDING_APPROVAL : OrderCancellation::STATUS_COMPLETED,
                'reason' => $payload['reason'],
                'other_reason' => $payload['other_reason'] ?? null,
                'customer_note' => $payload['customer_note'] ?? null,
                'requires_admin_approval' => $requiresApproval,
                'requested_at' => now(),
                'cancelled_at' => $requiresApproval ? null : now(),
            ]);

            if (! $requiresApproval) {
                $this->completeCancellation($cancellation, null, 'Instant customer cancellation.');
            }

            return $cancellation->fresh(['order', 'customer']);
        });
    }

    public function approve(OrderCancellation $cancellation, int $adminId, ?string $adminNote = null): OrderCancellation
    {
        return DB::transaction(function () use ($cancellation, $adminId, $adminNote): OrderCancellation {
            $cancellation = OrderCancellation::query()->with('order.items.variant')->lockForUpdate()->findOrFail($cancellation->id);

            if (! in_array($cancellation->status, [OrderCancellation::STATUS_REQUESTED, OrderCancellation::STATUS_PENDING_APPROVAL], true)) {
                throw ValidationException::withMessages(['status' => 'This cancellation request is already closed.']);
            }

            $cancellation->forceFill([
                'status' => OrderCancellation::STATUS_APPROVED,
                'admin_note' => $adminNote,
                'handled_by' => $adminId,
                'approved_at' => now(),
            ])->save();

            return $this->completeCancellation($cancellation, $adminId, $adminNote ?: 'Approved by admin.');
        });
    }

    public function reject(OrderCancellation $cancellation, int $adminId, string $adminNote): OrderCancellation
    {
        return DB::transaction(function () use ($cancellation, $adminId, $adminNote): OrderCancellation {
            $cancellation = OrderCancellation::query()->lockForUpdate()->findOrFail($cancellation->id);

            if (! in_array($cancellation->status, [OrderCancellation::STATUS_REQUESTED, OrderCancellation::STATUS_PENDING_APPROVAL], true)) {
                throw ValidationException::withMessages(['status' => 'This cancellation request is already closed.']);
            }

            $cancellation->forceFill([
                'status' => OrderCancellation::STATUS_REJECTED,
                'admin_note' => $adminNote,
                'handled_by' => $adminId,
                'rejected_at' => now(),
            ])->save();

            return $cancellation->fresh(['order', 'customer']);
        });
    }

    private function completeCancellation(OrderCancellation $cancellation, ?int $adminId, ?string $note): OrderCancellation
    {
        $order = $cancellation->order()->with('items.variant')->lockForUpdate()->firstOrFail();
        $courierPayload = $this->shippingProvider->cancelShipment($cancellation);

        $order->forceFill([
            'order_status' => Order::STATUS_CANCELLED,
            'shipping_status' => Order::SHIPPING_CANCELLED,
            'cancelled_at' => $order->cancelled_at ?: now(),
            'admin_notes' => trim((string) ($order->admin_notes . "\n" . ($note ?: 'Order cancelled.'))) ?: $order->admin_notes,
        ])->save();

        $this->inventory->restoreForOrder($order);
        $this->reservations->releaseForOrder($order);

        $cancellation->forceFill([
            'status' => OrderCancellation::STATUS_COMPLETED,
            'handled_by' => $adminId ?: $cancellation->handled_by,
            'cancelled_at' => $cancellation->cancelled_at ?: now(),
            'courier_payload' => $courierPayload,
        ])->save();

        $this->notifications->send($order->fresh(['address', 'items']), 'cancelled');

        return $cancellation->fresh(['order', 'customer']);
    }

    private function generateCancellationNumber(): string
    {
        do {
            $number = 'CAN-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (OrderCancellation::query()->where('cancellation_number', $number)->exists());

        return $number;
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\ReturnStatusHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ReturnExchangeService
{
    public function __construct(
        private readonly ReturnEligibilityService $eligibility,
        private readonly ReturnRefundService $refunds,
        private readonly ReturnInventoryService $inventory,
        private readonly ReturnNotificationService $notifications,
    ) {
    }

    public function create(Order $order, array $payload, array $files = []): ReturnRequest
    {
        if (! $this->eligibility->orderEligible($order)) {
            throw ValidationException::withMessages(['order' => 'This order is no longer eligible for return or exchange.']);
        }

        return DB::transaction(function () use ($order, $payload, $files): ReturnRequest {
            $returnRequest = ReturnRequest::create([
                'return_number' => $this->generateReturnNumber(),
                'order_id' => $order->id,
                'user_id' => (int) $order->user_id,
                'request_type' => $payload['request_type'],
                'status' => ReturnRequest::STATUS_REQUESTED,
                'reason' => $payload['reason'],
                'customer_note' => $payload['customer_note'] ?? null,
                'pickup_address_id' => $order->address_id,
                'requested_at' => now(),
            ]);

            foreach ($payload['items'] as $orderItemId => $itemPayload) {
                if (empty($itemPayload['selected'])) {
                    continue;
                }

                $orderItem = OrderItem::query()
                    ->where('order_id', $order->id)
                    ->findOrFail((int) $orderItemId);

                $quantity = (int) ($itemPayload['quantity'] ?? 0);

                if ($quantity < 1 || $quantity > $this->eligibility->availableQuantity($orderItem)) {
                    throw ValidationException::withMessages(['items' => 'One or more selected item quantities are no longer returnable.']);
                }

                $exchangeVariant = null;

                if ($payload['request_type'] === ReturnRequest::TYPE_EXCHANGE) {
                    $exchangeVariantId = (int) ($itemPayload['exchange_variant_id'] ?? 0);
                    $exchangeVariant = ProductVariant::query()
                        ->where('product_id', $orderItem->product_id)
                        ->whereKey($exchangeVariantId)
                        ->first();

                    if (! $exchangeVariant) {
                        throw ValidationException::withMessages(['items' => 'Please select a valid exchange variant for each exchange item.']);
                    }
                }

                $image = Arr::get($files, $orderItemId . '.image');
                $imagePath = $image instanceof UploadedFile
                    ? Storage::disk('public')->putFile('return-requests', $image)
                    : null;

                $returnRequest->items()->create([
                    'order_item_id' => $orderItem->id,
                    'product_id' => $orderItem->product_id,
                    'variant_id' => $orderItem->variant_id,
                    'sku' => $orderItem->sku_snapshot,
                    'quantity' => $quantity,
                    'item_price' => $orderItem->unit_price,
                    'reason' => $itemPayload['reason'] ?? $payload['reason'],
                    'condition_note' => $itemPayload['condition_note'] ?? null,
                    'exchange_variant_id' => $exchangeVariant?->id,
                    'exchange_size' => $exchangeVariant?->size_label,
                    'exchange_color' => $exchangeVariant?->color_name,
                    'image_path' => $imagePath,
                    'status' => ReturnRequest::STATUS_REQUESTED,
                ]);
            }

            if (! $returnRequest->items()->exists()) {
                throw ValidationException::withMessages(['items' => 'Please select at least one item.']);
            }

            $returnRequest->forceFill([
                'refund_amount' => $returnRequest->request_type === ReturnRequest::TYPE_RETURN ? $this->refunds->calculate($returnRequest) : null,
            ])->save();

            $this->recordHistory($returnRequest, null, ReturnRequest::STATUS_REQUESTED, 'Request submitted.', 'customer', (int) $order->user_id);
            $this->notifications->send($returnRequest->fresh(['order', 'customer', 'items']), 'submitted');

            return $returnRequest->fresh(['items', 'histories']);
        });
    }

    public function changeStatus(ReturnRequest $returnRequest, string $newStatus, array $payload = [], string $actorType = 'admin', ?int $actorId = null): ReturnRequest
    {
        return DB::transaction(function () use ($returnRequest, $newStatus, $payload, $actorType, $actorId): ReturnRequest {
            $returnRequest = ReturnRequest::query()->lockForUpdate()->findOrFail($returnRequest->id);
            $oldStatus = $returnRequest->status;

            $updates = [
                'status' => $newStatus,
                'admin_note' => $payload['admin_note'] ?? $returnRequest->admin_note,
            ];

            if ($newStatus === ReturnRequest::STATUS_APPROVED && ! $returnRequest->approved_at) {
                $updates['approved_at'] = now();
            }

            if (in_array($newStatus, [ReturnRequest::STATUS_COMPLETED, ReturnRequest::STATUS_CANCELLED], true) && ! $returnRequest->completed_at) {
                $updates['completed_at'] = now();
            }

            foreach (['refund_method', 'refund_amount', 'pickup_date', 'courier_name', 'tracking_number', 'tracking_url', 'return_shipment_id', 'rejection_reason'] as $field) {
                if (array_key_exists($field, $payload)) {
                    $updates[$field] = $payload[$field];
                }
            }

            if ($newStatus === ReturnRequest::STATUS_REFUND_INITIATED && empty($updates['refund_amount'])) {
                $updates['refund_amount'] = $this->refunds->calculate($returnRequest);
            }

            $returnRequest->update($updates);
            $returnRequest->items()->update(['status' => $newStatus]);

            $this->recordHistory($returnRequest, $oldStatus, $newStatus, $payload['note'] ?? $payload['admin_note'] ?? null, $actorType, $actorId);
            $this->inventory->handleStatusTransition($returnRequest->fresh('items.variant.product', 'items.exchangeVariant.product'), $oldStatus, $newStatus);
            $this->notifications->send($returnRequest->fresh(['order', 'customer', 'items']), $newStatus);

            return $returnRequest->fresh(['items', 'histories']);
        });
    }

    public function cancelByCustomer(ReturnRequest $returnRequest, int $customerId): ReturnRequest
    {
        if ((int) $returnRequest->user_id !== $customerId || ! $returnRequest->canCustomerCancel()) {
            throw ValidationException::withMessages(['return' => 'This request can no longer be cancelled.']);
        }

        return $this->changeStatus($returnRequest, ReturnRequest::STATUS_CANCELLED, ['note' => 'Cancelled by customer.'], 'customer', $customerId);
    }

    private function recordHistory(ReturnRequest $returnRequest, ?string $oldStatus, string $newStatus, ?string $note, string $actorType, ?int $actorId): void
    {
        ReturnStatusHistory::create([
            'return_request_id' => $returnRequest->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'note' => $note,
            'changed_by_type' => $actorType,
            'changed_by_id' => $actorId,
        ]);
    }

    private function generateReturnNumber(): string
    {
        do {
            $number = 'RET-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (ReturnRequest::query()->where('return_number', $number)->exists());

        return $number;
    }
}

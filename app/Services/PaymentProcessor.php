<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentRefund;
use Illuminate\Support\Facades\DB;

class PaymentProcessor
{
    public function __construct(
        private readonly OrderNotificationService $notifications,
        private readonly InventoryService $inventory,
        private readonly PaymentNotificationService $paymentNotifications,
    ) {
    }

    public function markPaid(Payment $payment, array $payload = []): Payment
    {
        return DB::transaction(function () use ($payment, $payload): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            if ($payment->status === Payment::STATUS_PAID && $order->payment_status === Payment::STATUS_PAID) {
                return $payment;
            }

            if ($order->stock_deducted && $order->stock_restored) {
                $this->inventory->redeductRestoredOrder($order);
                $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            }

            $paidAt = now();

            $payment->forceFill([
                'status' => Payment::STATUS_PAID,
                'raw_response' => $payload ?: $payment->raw_response,
                'paid_at' => $payment->paid_at ?: $paidAt,
                'failed_at' => null,
            ])->save();

            $order->forceFill([
                'payment_provider' => $payment->provider,
                'payment_status' => Payment::STATUS_PAID,
                'transaction_id' => $payment->provider_payment_id ?: $payment->provider_order_id ?: $order->transaction_id,
                'paid_at' => $order->paid_at ?: $paidAt,
            ])->save();

            $this->notifications->send($order->fresh(['address', 'items']), 'placed');
            $this->paymentNotifications->send($payment->fresh('order'), 'paid');

            return $payment->refresh();
        });
    }

    public function markFailed(Payment $payment, array $payload = []): Payment
    {
        return DB::transaction(function () use ($payment, $payload): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === Payment::STATUS_PAID) {
                return $payment;
            }

            $payment->forceFill([
                'status' => Payment::STATUS_FAILED,
                'raw_response' => $payload ?: $payment->raw_response,
                'failed_at' => $payment->failed_at ?: now(),
            ])->save();

            $order = $payment->order;

            $order?->update([
                'payment_status' => Payment::STATUS_FAILED,
            ]);

            if ($order) {
                $this->inventory->restoreForOrder($order->fresh(['items.variant']));
            }

            $this->paymentNotifications->send($payment->fresh('order'), 'failed');

            return $payment->refresh();
        });
    }

    public function markCancelled(Payment $payment, array $payload = []): Payment
    {
        return $this->markUnpaidFinal($payment, Payment::STATUS_CANCELLED, $payload, 'cancelled');
    }

    public function markExpired(Payment $payment, array $payload = []): Payment
    {
        return $this->markUnpaidFinal($payment, Payment::STATUS_EXPIRED, $payload, 'expired');
    }

    public function recordRefund(Payment $payment, float $amount, string $reference, ?string $reason, ?int $adminId): PaymentRefund
    {
        return DB::transaction(function () use ($payment, $amount, $reference, $reason, $adminId): PaymentRefund {
            $payment = Payment::query()->with('order')->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            $amount = round($amount, 2);
            $refundedTotal = round((float) $payment->refunds()->sum('amount') + $amount, 2);
            $paymentAmount = round((float) $payment->amount, 2);
            $status = $refundedTotal >= $paymentAmount ? Payment::STATUS_REFUNDED : Payment::STATUS_PARTIALLY_REFUNDED;

            $refund = PaymentRefund::create([
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'created_by' => $adminId,
                'amount' => $amount,
                'currency' => strtoupper($payment->currency ?: 'INR'),
                'refund_reference' => $reference,
                'status' => PaymentRefund::STATUS_COMPLETED,
                'reason' => $reason,
                'metadata' => [
                    'previous_payment_status' => $payment->status,
                    'refunded_total' => $refundedTotal,
                ],
                'refunded_at' => now(),
            ]);

            $payment->forceFill([
                'status' => $status,
                'raw_response' => array_merge($payment->raw_response ?? [], [
                    'latest_manual_refund' => [
                        'amount' => $amount,
                        'reference' => $reference,
                        'reason' => $reason,
                        'recorded_at' => now()->toIso8601String(),
                    ],
                ]),
            ])->save();

            $order->forceFill([
                'payment_status' => $status,
            ])->save();

            $this->paymentNotifications->send($payment->fresh('order'), $status);

            return $refund->fresh(['payment', 'order', 'creator']);
        });
    }

    private function markUnpaidFinal(Payment $payment, string $status, array $payload, string $event): Payment
    {
        return DB::transaction(function () use ($payment, $status, $payload, $event): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === Payment::STATUS_PAID || $payment->isRefunded()) {
                return $payment;
            }

            $payment->forceFill([
                'status' => $status,
                'raw_response' => $payload ?: $payment->raw_response,
                'failed_at' => $payment->failed_at ?: now(),
            ])->save();

            $order = $payment->order;

            $order?->update([
                'payment_status' => $status,
            ]);

            if ($order) {
                $this->inventory->restoreForOrder($order->fresh(['items.variant']));
            }

            $this->paymentNotifications->send($payment->fresh('order'), $event);

            return $payment->refresh();
        });
    }
}

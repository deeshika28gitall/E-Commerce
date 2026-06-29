<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PaymentNotificationService
{
    public function send(Payment $payment, string $event): void
    {
        $payment->loadMissing('order');
        $order = $payment->order;

        if (! $order?->customer_email) {
            return;
        }

        try {
            Mail::send('emails.payments.status', [
                'payment' => $payment,
                'order' => $order,
                'event' => $event,
                'subjectLine' => $this->subject($payment, $event),
                'messageLine' => $this->message($event),
                'company' => app(CompanyProfileService::class)->current(),
            ], function ($message) use ($order, $payment, $event): void {
                $message->to($order->customer_email, $order->customer_name)
                    ->subject($this->subject($payment, $event));
            });
        } catch (Throwable $exception) {
            Log::warning('Payment notification failed.', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function subject(Payment $payment, string $event): string
    {
        $orderNumber = $payment->order?->order_number ?: ('Payment #' . $payment->id);

        return match ($event) {
            'paid' => 'Your ' . $this->companyName() . ' payment was successful',
            'failed' => 'Your ' . $this->companyName() . ' payment could not be completed',
            'cancelled' => 'Your ' . $this->companyName() . ' payment was cancelled',
            'expired' => 'Your ' . $this->companyName() . ' payment session expired',
            'refunded', 'partially_refunded' => 'Your ' . $this->companyName() . ' refund has been recorded',
            default => $this->companyName() . ' payment update',
        } . ' - ' . $orderNumber;
    }

    private function message(string $event): string
    {
        return match ($event) {
            'paid' => 'We have received your payment and your order is confirmed.',
            'failed' => 'The payment attempt failed. You can retry payment from your account.',
            'cancelled' => 'The payment attempt was cancelled. Your order is still available for retry if eligible.',
            'expired' => 'The payment session expired before completion. You can retry payment from your account.',
            'refunded' => 'A refund has been recorded for this payment.',
            'partially_refunded' => 'A partial refund has been recorded for this payment.',
            default => 'Your payment status has been updated.',
        };
    }

    private function companyName(): string
    {
        return app(CompanyProfileService::class)->name();
    }
}

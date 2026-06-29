<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderNotificationService
{
    public function send(Order $order, string $event): void
    {
        if (! $order->customer_email) {
            return;
        }

        try {
            Mail::send('emails.orders.status', [
                'order' => $order->loadMissing(['address', 'items']),
                'event' => $event,
                'subjectLine' => $this->subject($order, $event),
                'messageLine' => $this->message($event),
                'company' => app(CompanyProfileService::class)->current(),
            ], function ($message) use ($order, $event): void {
                $message->to($order->customer_email, $order->customer_name)
                    ->subject($this->subject($order, $event));
            });
        } catch (Throwable $exception) {
            Log::warning('Order notification failed.', [
                'order_id' => $order->id,
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function subject(Order $order, string $event): string
    {
        return match ($event) {
            'placed' => 'Your ' . $this->companyName() . ' order has been placed',
            'shipped' => 'Your ' . $this->companyName() . ' order has shipped',
            'delivered' => 'Your ' . $this->companyName() . ' order has been delivered',
            'cancelled' => 'Your ' . $this->companyName() . ' order has been cancelled',
            default => $this->companyName() . ' order update',
        } . ' - ' . $order->order_number;
    }

    private function message(string $event): string
    {
        return match ($event) {
            'placed' => 'We have received your order and will begin preparing it shortly.',
            'shipped' => 'Your order is on its way. You can track the courier details in your account.',
            'delivered' => 'Your order has been delivered. We hope you love your Aaranya pieces.',
            'cancelled' => 'Your order has been cancelled as requested.',
            default => 'Your order status has been updated.',
        };
    }

    private function companyName(): string
    {
        return app(CompanyProfileService::class)->name();
    }
}

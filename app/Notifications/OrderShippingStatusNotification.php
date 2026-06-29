<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderShippingStatusNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Order $order, private readonly string $status)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = app(\App\Services\CompanyProfileService::class);
        $label = Order::shippingStatuses()[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
        $message = (new MailMessage)
            ->subject($company->name() . ' order ' . $this->order->order_number . ' - ' . $label)
            ->greeting('Order update from ' . $company->name())
            ->line('Order Number: ' . $this->order->order_number)
            ->line('Current Status: ' . $label);

        if ($this->order->tracking_number) {
            $message->line('Tracking Number: ' . $this->order->tracking_number);
        }

        if ($this->order->courier_name) {
            $message->line('Courier: ' . $this->order->courier_name);
        }

        if ($this->order->estimated_delivery_date) {
            $message->line('Estimated Delivery: ' . ist_date($this->order->estimated_delivery_date));
        }

        if ($this->order->tracking_url) {
            $message->action('Track Shipment', $this->order->tracking_url);
        }

        return $message->line('Thank you for shopping with ' . $company->name() . '.');
    }
}

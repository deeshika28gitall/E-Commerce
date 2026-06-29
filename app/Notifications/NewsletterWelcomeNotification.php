<?php

namespace App\Notifications;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewsletterWelcomeNotification extends Notification
{
    use Queueable;

    public function __construct(private NewsletterSubscriber $subscriber)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = app(\App\Services\CompanyProfileService::class);

        return (new MailMessage)
            ->subject('Welcome to ' . $company->name() . ' updates')
            ->greeting('Welcome to ' . $company->name())
            ->line('Thank you for subscribing to ' . $company->name() . ' updates.')
            ->line('We will send curated fashion edits, launches, and useful offers to ' . $this->subscriber->email . '.');
    }
}

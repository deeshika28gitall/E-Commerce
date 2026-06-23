<?php

namespace App\Notifications;

use App\Models\ContactEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactEnquiryAcknowledgementNotification extends Notification
{
    use Queueable;

    public function __construct(private ContactEnquiry $enquiry)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('We received your Aaranya enquiry')
            ->greeting('Thank you, ' . $this->enquiry->name)
            ->line('Your enquiry has been submitted successfully.')
            ->line('Our team will review your message and get back to you soon.')
            ->line('Subject: ' . $this->enquiry->subject);
    }
}

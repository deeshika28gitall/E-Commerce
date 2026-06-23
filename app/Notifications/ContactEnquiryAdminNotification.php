<?php

namespace App\Notifications;

use App\Models\ContactEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactEnquiryAdminNotification extends Notification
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
            ->subject('New contact enquiry: ' . $this->enquiry->subject)
            ->greeting('New contact enquiry')
            ->line('Name: ' . $this->enquiry->name)
            ->line('Email: ' . $this->enquiry->email)
            ->line('Phone: ' . $this->enquiry->phone)
            ->line('Subject: ' . $this->enquiry->subject)
            ->line('Message: ' . $this->enquiry->message);
    }
}

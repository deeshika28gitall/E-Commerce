<?php

namespace App\Notifications;

use App\Models\NewsletterCampaign;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewsletterCampaignNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly NewsletterCampaign $campaign)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->campaign->subject)
            ->view('emails.newsletter-campaign', [
                'campaign' => $this->campaign,
                'company' => app(\App\Services\CompanyProfileService::class)->current(),
            ]);
    }
}

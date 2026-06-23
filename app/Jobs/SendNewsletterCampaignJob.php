<?php

namespace App\Jobs;

use App\Models\NewsletterCampaign;
use App\Services\NewsletterCampaignSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNewsletterCampaignJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $campaignId)
    {
    }

    public function handle(NewsletterCampaignSender $sender): void
    {
        $campaign = NewsletterCampaign::find($this->campaignId);

        if ($campaign) {
            $sender->sendToActiveSubscribers($campaign, true);
        }
    }
}

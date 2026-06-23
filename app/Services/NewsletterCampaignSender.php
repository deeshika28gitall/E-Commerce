<?php

namespace App\Services;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterCampaignLog;
use App\Models\NewsletterSubscriber;
use App\Notifications\NewsletterCampaignNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NewsletterCampaignSender
{
    public function sendToActiveSubscribers(NewsletterCampaign $campaign, bool $force = false): NewsletterCampaign
    {
        $campaign->refresh();

        if (! $force && ! $campaign->isSendable()) {
            return $campaign;
        }

        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }

        $totalRecipients = NewsletterSubscriber::query()
            ->where('status', NewsletterSubscriber::STATUS_ACTIVE)
            ->count();

        $campaign->forceFill([
            'status' => NewsletterCampaign::STATUS_DRAFT,
            'total_recipients' => $totalRecipients,
            'sent_count' => 0,
            'failed_count' => 0,
            'sent_at' => null,
        ])->save();

        $campaign->logs()->delete();

        $sentCount = 0;
        $failedCount = 0;

        NewsletterSubscriber::query()
            ->where('status', NewsletterSubscriber::STATUS_ACTIVE)
            ->orderBy('id')
            ->chunkById(100, function ($subscribers) use ($campaign, &$sentCount, &$failedCount): void {
                foreach ($subscribers as $subscriber) {
                    try {
                        Notification::route('mail', $subscriber->email)
                            ->notify(new NewsletterCampaignNotification($campaign));

                        NewsletterCampaignLog::create([
                            'campaign_id' => $campaign->id,
                            'subscriber_id' => $subscriber->id,
                            'email' => $subscriber->email,
                            'status' => NewsletterCampaignLog::STATUS_SENT,
                            'sent_at' => now(),
                        ]);

                        $sentCount++;
                    } catch (Throwable $exception) {
                        NewsletterCampaignLog::create([
                            'campaign_id' => $campaign->id,
                            'subscriber_id' => $subscriber->id,
                            'email' => $subscriber->email,
                            'status' => NewsletterCampaignLog::STATUS_FAILED,
                            'error_message' => $exception->getMessage(),
                        ]);

                        Log::warning('Newsletter campaign email failed.', [
                            'campaign_id' => $campaign->id,
                            'subscriber_id' => $subscriber->id,
                            'email' => $subscriber->email,
                            'message' => $exception->getMessage(),
                        ]);

                        $failedCount++;
                    }
                }

                $campaign->forceFill([
                    'sent_count' => $sentCount,
                    'failed_count' => $failedCount,
                ])->save();
            });

        $campaign->forceFill([
            'status' => $failedCount > 0 ? NewsletterCampaign::STATUS_FAILED : NewsletterCampaign::STATUS_SENT,
            'total_recipients' => $totalRecipients,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'sent_at' => now(),
        ])->save();

        return $campaign->refresh();
    }

    public function sendTest(NewsletterCampaign $campaign, string $email): void
    {
        Notification::route('mail', strtolower(trim($email)))
            ->notify(new NewsletterCampaignNotification($campaign));
    }
}

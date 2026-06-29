<?php

namespace App\Services;

use App\Models\ReturnRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ReturnNotificationService
{
    public function send(ReturnRequest $returnRequest, string $event): void
    {
        $returnRequest->loadMissing(['order', 'customer', 'items']);
        $email = $returnRequest->customer?->email ?: $returnRequest->order?->customer_email;

        if (! $email) {
            return;
        }

        try {
            Mail::send('emails.returns.status', [
                'returnRequest' => $returnRequest,
                'event' => $event,
                'subjectLine' => $this->subject($returnRequest, $event),
                'messageLine' => $this->message($event),
                'company' => app(CompanyProfileService::class)->current(),
            ], function ($message) use ($returnRequest, $event, $email): void {
                $message->to($email, $returnRequest->customer?->display_name ?: $returnRequest->order?->customer_name)
                    ->subject($this->subject($returnRequest, $event));
            });
        } catch (Throwable $exception) {
            Log::warning('Return notification failed.', [
                'return_request_id' => $returnRequest->id,
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function subject(ReturnRequest $returnRequest, string $event): string
    {
        return match ($event) {
            'submitted' => 'Your ' . $this->companyName() . ' return request was submitted',
            'approved' => 'Your ' . $this->companyName() . ' return request was approved',
            'rejected' => 'Your ' . $this->companyName() . ' return request was rejected',
            'pickup_scheduled' => 'Your ' . $this->companyName() . ' return pickup was scheduled',
            'received' => 'Your ' . $this->companyName() . ' return was received',
            'refund_initiated' => 'Your ' . $this->companyName() . ' refund was initiated',
            'refunded' => 'Your ' . $this->companyName() . ' refund is complete',
            'exchange_processing' => 'Your ' . $this->companyName() . ' exchange is processing',
            'exchange_shipped' => 'Your ' . $this->companyName() . ' exchange has shipped',
            'completed' => 'Your ' . $this->companyName() . ' return request is complete',
            default => $this->companyName() . ' return request update',
        } . ' - ' . $returnRequest->return_number;
    }

    private function message(string $event): string
    {
        return match ($event) {
            'submitted' => 'We have received your request and our team will review it shortly.',
            'approved' => 'Your request has been approved. Pickup details will be updated soon.',
            'rejected' => 'Your request could not be approved. Please check the request details for the reason.',
            'pickup_scheduled' => 'Your return pickup has been scheduled.',
            'received' => 'We have received the returned item and will complete the next checks.',
            'refund_initiated' => 'Your refund has been initiated manually by our team.',
            'refunded' => 'Your refund has been marked complete.',
            'exchange_processing' => 'Your exchange replacement is being processed.',
            'exchange_shipped' => 'Your exchange replacement has shipped.',
            'completed' => 'Your return or exchange request has been completed.',
            default => 'Your return or exchange request has been updated.',
        };
    }

    private function companyName(): string
    {
        return app(CompanyProfileService::class)->name();
    }
}

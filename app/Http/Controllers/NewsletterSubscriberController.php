<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use App\Notifications\NewsletterWelcomeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

class NewsletterSubscriberController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email:rfc', 'max:191'],
        ], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
        ]);

        $email = strtolower(trim($validated['email']));

        $exists = NewsletterSubscriber::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'email' => 'This email is already subscribed.',
            ])->errorBag('newsletter');
        }

        $subscriber = NewsletterSubscriber::create([
            'email' => $email,
            'status' => NewsletterSubscriber::STATUS_ACTIVE,
            'subscribed_at' => now(),
        ]);

        $this->sendWelcomeEmail($subscriber);

        return back()->with('newsletter_success', 'Thank you for subscribing.');
    }

    private function sendWelcomeEmail(NewsletterSubscriber $subscriber): void
    {
        if (! $this->smtpConfigured()) {
            return;
        }

        try {
            Notification::route('mail', $subscriber->email)
                ->notify(new NewsletterWelcomeNotification($subscriber));
        } catch (Throwable $exception) {
            Log::warning('Newsletter welcome email failed.', [
                'subscriber_id' => $subscriber->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function smtpConfigured(): bool
    {
        if (config('mail.default') === 'log') {
            return filled(config('mail.from.address'));
        }

        return config('mail.default') === 'smtp'
            && filled(config('mail.mailers.smtp.host'))
            && filled(config('mail.mailers.smtp.port'))
            && filled(config('mail.from.address'));
    }
}

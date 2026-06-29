<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(protected string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = app(\App\Services\CompanyProfileService::class);
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Reset your ' . $company->name() . ' password')
            ->view('emails.customer-password-reset', [
                'resetUrl' => $resetUrl,
                'notifiable' => $notifiable,
                'appName' => $company->name(),
                'expires' => (int) config('auth.passwords.users.expire', 60),
            ]);
    }
}

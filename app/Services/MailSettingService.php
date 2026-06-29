<?php

namespace App\Services;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class MailSettingService
{
    public function active(): ?MailSetting
    {
        if (! $this->tableExists()) {
            return null;
        }

        return MailSetting::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();
    }

    public function current(): ?MailSetting
    {
        if (! $this->tableExists()) {
            return null;
        }

        return MailSetting::query()
            ->latest('id')
            ->first();
    }

    public function applyActiveSettings(bool $forgetResolvedMailers = true): bool
    {
        $setting = $this->active();

        if (! $setting?->canApply()) {
            return false;
        }

        $this->apply($setting, $forgetResolvedMailers);

        return true;
    }

    public function apply(MailSetting $setting, bool $forgetResolvedMailers = true): void
    {
        if (! $setting->canApply()) {
            return;
        }

        $config = [
            'mail.default' => $setting->mailer,
            'mail.from.address' => $setting->from_email,
            'mail.from.name' => $setting->from_name,
        ];

        if ($setting->usesSmtp()) {
            $encryption = $this->normalizeEncryption($setting->encryption);

            $config = array_merge($config, [
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $setting->host,
                'mail.mailers.smtp.port' => $setting->port,
                'mail.mailers.smtp.username' => $setting->username,
                'mail.mailers.smtp.password' => $setting->smtp_password,
                'mail.mailers.smtp.encryption' => $encryption,
                'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : null,
            ]);
        }

        config($config);

        if ($forgetResolvedMailers && method_exists(Mail::getFacadeRoot(), 'forgetMailers')) {
            Mail::forgetMailers();
        }
    }

    public function mask(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return 'Not saved';
        }

        return Str::repeat('*', 12);
    }

    private function normalizeEncryption(?string $encryption): ?string
    {
        $encryption = strtolower(trim((string) $encryption));

        return in_array($encryption, ['tls', 'ssl'], true) ? $encryption : null;
    }

    private function tableExists(): bool
    {
        try {
            return Schema::hasTable('mail_settings');
        } catch (Throwable) {
            return false;
        }
    }
}

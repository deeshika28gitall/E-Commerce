<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailSetting extends Model
{
    public const MAILER_SMTP = 'smtp';
    public const MAILER_LOG = 'log';

    protected $fillable = [
        'mailer',
        'host',
        'port',
        'username',
        'smtp_password',
        'encryption',
        'from_email',
        'from_name',
        'is_active',
    ];

    protected $hidden = [
        'smtp_password',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'port' => 'integer',
            'smtp_password' => 'encrypted',
        ];
    }

    public function usesSmtp(): bool
    {
        return $this->mailer === self::MAILER_SMTP;
    }

    public function hasSmtpCredentials(): bool
    {
        return filled($this->host)
            && filled($this->port)
            && filled($this->username)
            && filled($this->smtp_password)
            && filled($this->from_email)
            && filled($this->from_name);
    }

    public function canApply(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->mailer === self::MAILER_LOG) {
            return filled($this->from_email) && filled($this->from_name);
        }

        return $this->usesSmtp() && $this->hasSmtpCredentials();
    }
}

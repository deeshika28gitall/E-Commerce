<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGatewaySetting extends Model
{
    public const PROVIDER_COD = 'cod';
    public const PROVIDER_STRIPE = 'stripe';
    public const PROVIDER_RAZORPAY = 'razorpay';

    protected $fillable = [
        'provider',
        'mode',
        'is_enabled',
        'status',
        'public_key',
        'secret_key',
        'webhook_secret',
        'currency',
        'extra_data',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'secret_key' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'extra_data' => 'array',
        ];
    }

    public function isActive(): bool
    {
        return $this->is_enabled && $this->status === 'active';
    }

    public function hasCompleteKeys(): bool
    {
        return match ($this->provider) {
            self::PROVIDER_COD => true,
            self::PROVIDER_STRIPE => filled($this->public_key) && filled($this->secret_key),
            self::PROVIDER_RAZORPAY => filled($this->public_key) && filled($this->secret_key),
            default => false,
        };
    }

    public function isCustomerAvailable(): bool
    {
        return $this->isActive() && $this->hasCompleteKeys();
    }
}

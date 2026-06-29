<?php

namespace App\Services;

use App\Models\PaymentGatewaySetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PaymentGatewaySettings
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function defaults(): array
    {
        return [
            PaymentGatewaySetting::PROVIDER_COD => [
                'provider' => PaymentGatewaySetting::PROVIDER_COD,
                'mode' => 'test',
                'is_enabled' => true,
                'status' => 'active',
                'currency' => 'INR',
            ],
            PaymentGatewaySetting::PROVIDER_STRIPE => [
                'provider' => PaymentGatewaySetting::PROVIDER_STRIPE,
                'mode' => 'test',
                'is_enabled' => false,
                'status' => 'inactive',
                'currency' => 'INR',
            ],
            PaymentGatewaySetting::PROVIDER_RAZORPAY => [
                'provider' => PaymentGatewaySetting::PROVIDER_RAZORPAY,
                'mode' => 'test',
                'is_enabled' => false,
                'status' => 'inactive',
                'currency' => 'INR',
            ],
        ];
    }

    public function all(): Collection
    {
        $records = PaymentGatewaySetting::query()
            ->whereIn('provider', array_keys($this->defaults()))
            ->get()
            ->keyBy('provider');

        return collect($this->defaults())
            ->map(fn (array $defaults, string $provider) => $records->get($provider) ?: new PaymentGatewaySetting($defaults));
    }

    public function for(string $provider): PaymentGatewaySetting
    {
        return $this->all()->get($provider) ?: new PaymentGatewaySetting($this->defaults()[$provider] ?? [
            'provider' => $provider,
            'mode' => 'test',
            'is_enabled' => false,
            'status' => 'inactive',
            'currency' => 'INR',
        ]);
    }

    public function defaultProvider(): string
    {
        $cod = $this->for(PaymentGatewaySetting::PROVIDER_COD);
        $configured = data_get($cod->extra_data, 'default_provider', PaymentGatewaySetting::PROVIDER_COD);

        return in_array($configured, array_keys($this->defaults()), true)
            ? $configured
            : PaymentGatewaySetting::PROVIDER_COD;
    }

    public function customerMethods(): Collection
    {
        $available = $this->all()
            ->filter(fn (PaymentGatewaySetting $setting) => $setting->isCustomerAvailable());

        $default = $this->defaultProvider();

        if (! $available->has($default)) {
            $default = $available->keys()->first() ?: PaymentGatewaySetting::PROVIDER_COD;
        }

        return $available->map(function (PaymentGatewaySetting $setting, string $provider) use ($default): array {
            return [
                'provider' => $provider,
                'label' => $this->label($provider),
                'currency' => strtoupper($setting->currency ?: 'INR'),
                'is_default' => $provider === $default,
                'public_key' => $provider === PaymentGatewaySetting::PROVIDER_RAZORPAY ? $setting->public_key : null,
            ];
        })->values();
    }

    public function label(string $provider): string
    {
        return match ($provider) {
            PaymentGatewaySetting::PROVIDER_STRIPE => 'Stripe',
            PaymentGatewaySetting::PROVIDER_RAZORPAY => 'Razorpay',
            default => 'Cash on Delivery',
        };
    }

    public function mask(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return 'Not saved';
        }

        $prefix = Str::before($value, '_');
        $suffix = Str::substr($value, -4);

        if (Str::contains($value, '_')) {
            $second = Str::between($value, $prefix . '_', '_');
            $visiblePrefix = $second !== '' ? $prefix . '_' . $second . '_' : $prefix . '_';

            return $visiblePrefix . '********' . $suffix;
        }

        return Str::substr($value, 0, 4) . '********' . $suffix;
    }
}

<?php

namespace App\Services;

use App\Models\CourierIntegration;
use App\Models\ShippingSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ShippingSettingsService
{
    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'default_method' => ShippingSetting::METHOD_FLAT_RATE,
            'flat_rate' => 0,
            'free_shipping_enabled' => false,
            'free_shipping_minimum_order' => null,
            'local_delivery_enabled' => false,
            'store_pickup_enabled' => false,
            'currency' => 'INR',
            'estimated_delivery_days' => 5,
            'shipping_tax_included' => false,
            'is_enabled' => true,
        ];
    }

    public function current(): ShippingSetting
    {
        return ShippingSetting::query()->latest('id')->first() ?: new ShippingSetting($this->defaults());
    }

    public function persist(array $attributes): ShippingSetting
    {
        $setting = ShippingSetting::query()->latest('id')->first();

        return $setting
            ? tap($setting)->update($attributes)
            : ShippingSetting::query()->create($attributes);
    }

    public function couriers(): Collection
    {
        $records = CourierIntegration::query()
            ->whereIn('provider', array_keys(CourierIntegration::providers()))
            ->get()
            ->keyBy('provider');

        return collect(CourierIntegration::providers())
            ->map(fn (string $name, string $provider) => $records->get($provider) ?: new CourierIntegration([
                'provider' => $provider,
                'name' => $name,
                'environment' => 'test',
                'is_enabled' => false,
            ]));
    }

    public function mask(?string $value): string
    {
        return filled($value) ? Str::repeat('*', 12) : 'Not saved';
    }
}

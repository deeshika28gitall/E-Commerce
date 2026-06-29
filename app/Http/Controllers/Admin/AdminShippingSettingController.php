<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourierIntegration;
use App\Models\ShippingSetting;
use App\Services\ShippingSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminShippingSettingController extends Controller
{
    public function edit(ShippingSettingsService $settings): View
    {
        return view('admin.settings.shipping', [
            'setting' => $settings->current(),
            'couriers' => $settings->couriers(),
            'masker' => $settings,
        ]);
    }

    public function update(Request $request, ShippingSettingsService $settings): RedirectResponse
    {
        $validated = $request->validate([
            'default_method' => ['required', Rule::in(array_keys(ShippingSetting::methods()))],
            'flat_rate' => ['required', 'numeric', 'min:0', 'max:999999'],
            'free_shipping_enabled' => ['nullable', 'boolean'],
            'free_shipping_minimum_order' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'local_delivery_enabled' => ['nullable', 'boolean'],
            'store_pickup_enabled' => ['nullable', 'boolean'],
            'currency' => ['required', 'string', 'size:3'],
            'estimated_delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
            'shipping_tax_included' => ['nullable', 'boolean'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $settings->persist([
            'default_method' => $validated['default_method'],
            'flat_rate' => $validated['flat_rate'],
            'free_shipping_enabled' => $request->boolean('free_shipping_enabled'),
            'free_shipping_minimum_order' => $validated['free_shipping_minimum_order'] ?? null,
            'local_delivery_enabled' => $request->boolean('local_delivery_enabled'),
            'store_pickup_enabled' => $request->boolean('store_pickup_enabled'),
            'currency' => strtoupper($validated['currency']),
            'estimated_delivery_days' => $validated['estimated_delivery_days'],
            'shipping_tax_included' => $request->boolean('shipping_tax_included'),
            'is_enabled' => $request->boolean('is_enabled'),
        ]);

        return redirect()->route('admin.settings.shipping.edit')->with('admin_success', 'Shipping settings saved successfully.');
    }

    public function updateCouriers(Request $request, ShippingSettingsService $settings): RedirectResponse
    {
        $payload = $request->validate([
            'couriers' => ['required', 'array'],
            'couriers.*.is_enabled' => ['nullable', 'boolean'],
            'couriers.*.api_base_url' => ['nullable', 'url', 'max:255'],
            'couriers.*.api_key' => ['nullable', 'string', 'max:500'],
            'couriers.*.api_secret' => ['nullable', 'string', 'max:500'],
            'couriers.*.client_id' => ['nullable', 'string', 'max:255'],
            'couriers.*.client_secret' => ['nullable', 'string', 'max:500'],
            'couriers.*.webhook_secret' => ['nullable', 'string', 'max:500'],
            'couriers.*.environment' => ['required', Rule::in(['test', 'live'])],
        ]);

        $existing = $settings->couriers()->keyBy('provider');

        foreach (CourierIntegration::providers() as $provider => $name) {
            $input = $payload['couriers'][$provider] ?? [];
            $current = $existing->get($provider);

            CourierIntegration::query()->updateOrCreate(
                ['provider' => $provider],
                [
                    'name' => $name,
                    'is_enabled' => (bool) ($input['is_enabled'] ?? false),
                    'api_base_url' => trim((string) ($input['api_base_url'] ?? '')) ?: null,
                    'api_key' => filled($input['api_key'] ?? null) ? $input['api_key'] : $current?->api_key,
                    'api_secret' => filled($input['api_secret'] ?? null) ? $input['api_secret'] : $current?->api_secret,
                    'client_id' => trim((string) ($input['client_id'] ?? '')) ?: null,
                    'client_secret' => filled($input['client_secret'] ?? null) ? $input['client_secret'] : $current?->client_secret,
                    'webhook_secret' => filled($input['webhook_secret'] ?? null) ? $input['webhook_secret'] : $current?->webhook_secret,
                    'environment' => $input['environment'] ?? 'test',
                ]
            );
        }

        return redirect()->route('admin.settings.shipping.edit')->with('admin_success', 'Courier integrations saved successfully.');
    }
}

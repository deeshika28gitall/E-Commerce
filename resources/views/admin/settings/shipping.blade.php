@extends('layouts.admin')

@section('page_title', 'Shipping Settings')
@section('heading', 'Shipping settings')

@section('content')
<form class="admin-form payment-settings-form" action="{{ route('admin.settings.shipping.update') }}" method="POST">
    @csrf
    @method('PUT')
    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Shipping</p>
                <h2>Shipping module</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            <div class="payment-field">
                <label for="default-method">Default Shipping Method</label>
                <select id="default-method" name="default_method" required>
                    @foreach (\App\Models\ShippingSetting::methods() as $value => $label)
                        <option value="{{ $value }}" @selected(old('default_method', $setting->default_method) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('default_method') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="shipping-currency">Shipping Currency</label>
                <input id="shipping-currency" name="currency" maxlength="3" value="{{ old('currency', $setting->currency ?? 'INR') }}" required>
                @error('currency') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="flat-rate">Flat Rate</label>
                <input id="flat-rate" type="number" step="0.01" min="0" name="flat_rate" value="{{ old('flat_rate', $setting->flat_rate ?? 0) }}" required>
                @error('flat_rate') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="free-minimum">Free Shipping Minimum Order</label>
                <input id="free-minimum" type="number" step="0.01" min="0" name="free_shipping_minimum_order" value="{{ old('free_shipping_minimum_order', $setting->free_shipping_minimum_order) }}">
                @error('free_shipping_minimum_order') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="estimated-days">Estimated Delivery Days</label>
                <input id="estimated-days" type="number" min="1" max="365" name="estimated_delivery_days" value="{{ old('estimated_delivery_days', $setting->estimated_delivery_days ?? 5) }}" required>
                @error('estimated_delivery_days') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            @foreach ([
                'is_enabled' => 'Enable Shipping Module',
                'free_shipping_enabled' => 'Free Shipping',
                'local_delivery_enabled' => 'Local Delivery',
                'store_pickup_enabled' => 'Store Pickup',
                'shipping_tax_included' => 'Shipping Tax Included',
            ] as $field => $label)
                <label class="payment-switch-row form-check form-switch">
                    <span><strong>{{ $label }}</strong></span>
                    <input class="form-check-input" type="checkbox" role="switch" name="{{ $field }}" value="1" @checked(old($field, $setting->{$field} ?? false))>
                </label>
            @endforeach
        </div>
    </section>
    <div class="admin-card payment-settings-footer mb-4">
        <button type="submit">Save Shipping Settings</button>
    </div>
</form>

<form class="admin-form payment-settings-form" action="{{ route('admin.settings.shipping.couriers') }}" method="POST">
    @csrf
    @method('PUT')
    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Courier Integrations</p>
                <h2>API-ready courier credentials</h2>
            </div>
        </div>
        <div class="shipping-courier-stack">
            @foreach ($couriers as $courier)
                @php $provider = $courier->provider; @endphp
                <article class="shipping-courier-card">
                    <div class="shipping-courier-card-header">
                        <div>
                            <p class="admin-kicker mb-1">{{ $courier->name }}</p>
                            <h3>{{ $courier->name }}</h3>
                        </div>
                        <label class="payment-switch-row form-check form-switch shipping-courier-toggle">
                            <span><strong>Enable</strong><small>{{ ucfirst($courier->environment ?? 'test') }} mode</small></span>
                            <input class="form-check-input" type="checkbox" role="switch" name="couriers[{{ $provider }}][is_enabled]" value="1" @checked(old("couriers.$provider.is_enabled", $courier->is_enabled))>
                        </label>
                    </div>
                    <div class="payment-settings-grid">
                        <div class="payment-field">
                            <label>API Base URL</label>
                            <input name="couriers[{{ $provider }}][api_base_url]" value="{{ old("couriers.$provider.api_base_url", $courier->api_base_url) }}" placeholder="https://api.example.com">
                            @error("couriers.$provider.api_base_url") <p class="admin-field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="payment-field">
                            <label>Environment</label>
                            <select name="couriers[{{ $provider }}][environment]">
                                <option value="test" @selected(old("couriers.$provider.environment", $courier->environment ?? 'test') === 'test')>Test</option>
                                <option value="live" @selected(old("couriers.$provider.environment", $courier->environment ?? 'test') === 'live')>Live</option>
                            </select>
                        </div>
                        @foreach (['api_key' => 'API Key', 'api_secret' => 'API Secret', 'client_id' => 'Client ID', 'client_secret' => 'Client Secret', 'webhook_secret' => 'Webhook Secret'] as $field => $label)
                            <div class="payment-field">
                                <label>{{ $label }}</label>
                                <input type="{{ str_contains($field, 'secret') || $field === 'api_key' ? 'password' : 'text' }}" name="couriers[{{ $provider }}][{{ $field }}]" value="" placeholder="{{ $field === 'client_id' ? ($courier->{$field} ?: 'Not saved') : $masker->mask($courier->{$field}) }}" autocomplete="new-password">
                                @error("couriers.$provider.$field") <p class="admin-field-error">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    </section>
    <div class="admin-card payment-settings-footer mt-4">
        <button type="submit">Save Courier Integrations</button>
    </div>
</form>
@endsection

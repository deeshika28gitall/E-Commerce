@extends('layouts.admin')

@section('page_title', 'Payment Settings')
@section('heading', 'Payment settings')

@section('content')
@php
    $cod = $settings->get(\App\Models\PaymentGatewaySetting::PROVIDER_COD);
    $stripe = $settings->get(\App\Models\PaymentGatewaySetting::PROVIDER_STRIPE);
    $razorpay = $settings->get(\App\Models\PaymentGatewaySetting::PROVIDER_RAZORPAY);
@endphp

<form class="admin-form payment-settings-form" action="{{ route('admin.settings.payment.update') }}" method="POST">
    @csrf
    @method('PUT')

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card payment-settings-card--gateway mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">General</p>
                <h2>Gateway controls</h2>
            </div>
        </div>

        <div class="payment-gateway-grid">
            <div class="payment-gateway-column">
                <div class="payment-field">
                    <label for="default-provider">Default payment method</label>
                    <select id="default-provider" name="default_provider" required>
                        <option value="cod" @selected(old('default_provider', $defaultProvider) === 'cod')>Cash on Delivery</option>
                        <option value="stripe" @selected(old('default_provider', $defaultProvider) === 'stripe')>Stripe</option>
                        <option value="razorpay" @selected(old('default_provider', $defaultProvider) === 'razorpay')>Razorpay</option>
                    </select>
                    @error('default_provider') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>

                <label class="payment-switch-row form-check form-switch">
                    <span>
                        <strong>Enable Cash on Delivery</strong>
                        <small>Keep offline payments available at checkout.</small>
                    </span>
                    <input class="form-check-input" type="checkbox" role="switch" name="cod_enabled" value="1" @checked(old('cod_enabled', $cod->is_enabled ?? true))>
                </label>
            </div>

            <div class="payment-gateway-column payment-gateway-column--right">
                <div class="payment-field">
                    <label for="payment-mode">Payment mode</label>
                    <select id="payment-mode" name="mode" required>
                        <option value="test" @selected(old('mode', $cod->mode ?? 'test') === 'test')>Test</option>
                        <option value="live" @selected(old('mode', $cod->mode ?? 'test') === 'live')>Live</option>
                    </select>
                    @error('mode') <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>

                <label class="payment-switch-row form-check form-switch">
                    <span>
                        <strong>Enable Stripe</strong>
                        <small>Show Stripe when active keys are saved.</small>
                    </span>
                    <input class="form-check-input" type="checkbox" role="switch" name="stripe_enabled" value="1" @checked(old('stripe_enabled', $stripe->is_enabled ?? false))>
                </label>

                <label class="payment-switch-row form-check form-switch">
                    <span>
                        <strong>Enable Razorpay</strong>
                        <small>Show Razorpay when active keys are saved.</small>
                    </span>
                    <input class="form-check-input" type="checkbox" role="switch" name="razorpay_enabled" value="1" @checked(old('razorpay_enabled', $razorpay->is_enabled ?? false))>
                </label>
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Stripe</p>
                <h2>Stripe Checkout</h2>
                @if (($stripe->is_enabled ?? false) && ! $stripe->hasCompleteKeys())
                    <p class="admin-field-error mb-0">Stripe is enabled but keys are incomplete.</p>
                @endif
            </div>
        </div>
        <div class="payment-settings-grid">
            <div class="payment-field">
                <label for="stripe-status">Stripe status</label>
                <select id="stripe-status" name="stripe_status" required>
                    <option value="inactive" @selected(old('stripe_status', $stripe->status ?? 'inactive') === 'inactive')>Inactive</option>
                    <option value="active" @selected(old('stripe_status', $stripe->status ?? 'inactive') === 'active')>Active</option>
                </select>
            </div>
            <div class="payment-field">
                <label for="stripe-currency">Stripe currency</label>
                <input id="stripe-currency" name="stripe_currency" value="{{ old('stripe_currency', $stripe->currency ?? 'INR') }}" maxlength="3" required>
                @error('stripe_currency') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="stripe-public-key">Stripe publishable key</label>
                <input id="stripe-public-key" name="stripe_public_key" value="{{ old('stripe_public_key', $stripe->public_key) }}" placeholder="pk_test_...">
                @error('stripe_public_key') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="stripe-secret-key">Stripe secret key</label>
                <div class="payment-secret-field">
                    <input id="stripe-secret-key" type="password" name="stripe_secret_key" value="" placeholder="{{ $masker->mask($stripe->secret_key) }}" autocomplete="new-password" data-password-input>
                    <button type="button" aria-label="Show password" aria-pressed="false" data-password-toggle data-password-target="#stripe-secret-key">
                        <span aria-hidden="true">Show</span>
                    </button>
                </div>
                @error('stripe_secret_key') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="stripe-webhook-secret">Stripe webhook secret</label>
                <div class="payment-secret-field">
                    <input id="stripe-webhook-secret" type="password" name="stripe_webhook_secret" value="" placeholder="{{ $masker->mask($stripe->webhook_secret) }}" autocomplete="new-password" data-password-input>
                    <button type="button" aria-label="Show password" aria-pressed="false" data-password-toggle data-password-target="#stripe-webhook-secret">
                        <span aria-hidden="true">Show</span>
                    </button>
                </div>
                @error('stripe_webhook_secret') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Razorpay</p>
                <h2>Razorpay Checkout</h2>
                @if (($razorpay->is_enabled ?? false) && ! $razorpay->hasCompleteKeys())
                    <p class="admin-field-error mb-0">Razorpay is enabled but keys are incomplete.</p>
                @endif
            </div>
        </div>
        <div class="payment-settings-grid">
            <div class="payment-field">
                <label for="razorpay-status">Razorpay status</label>
                <select id="razorpay-status" name="razorpay_status" required>
                    <option value="inactive" @selected(old('razorpay_status', $razorpay->status ?? 'inactive') === 'inactive')>Inactive</option>
                    <option value="active" @selected(old('razorpay_status', $razorpay->status ?? 'inactive') === 'active')>Active</option>
                </select>
            </div>
            <div class="payment-field">
                <label for="razorpay-currency">Razorpay currency</label>
                <input id="razorpay-currency" name="razorpay_currency" value="{{ old('razorpay_currency', $razorpay->currency ?? 'INR') }}" maxlength="3" required>
                @error('razorpay_currency') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="razorpay-public-key">Razorpay key ID</label>
                <input id="razorpay-public-key" name="razorpay_public_key" value="{{ old('razorpay_public_key', $razorpay->public_key) }}" placeholder="rzp_test_...">
                @error('razorpay_public_key') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="razorpay-secret-key">Razorpay key secret</label>
                <div class="payment-secret-field">
                    <input id="razorpay-secret-key" type="password" name="razorpay_secret_key" value="" placeholder="{{ $masker->mask($razorpay->secret_key) }}" autocomplete="new-password" data-password-input>
                    <button type="button" aria-label="Show password" aria-pressed="false" data-password-toggle data-password-target="#razorpay-secret-key">
                        <span aria-hidden="true">Show</span>
                    </button>
                </div>
                @error('razorpay_secret_key') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="razorpay-webhook-secret">Razorpay webhook secret</label>
                <div class="payment-secret-field">
                    <input id="razorpay-webhook-secret" type="password" name="razorpay_webhook_secret" value="" placeholder="{{ $masker->mask($razorpay->webhook_secret) }}" autocomplete="new-password" data-password-input>
                    <button type="button" aria-label="Show password" aria-pressed="false" data-password-toggle data-password-target="#razorpay-webhook-secret">
                        <span aria-hidden="true">Show</span>
                    </button>
                </div>
                @error('razorpay_webhook_secret') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <div class="admin-card payment-settings-footer">
        <button type="submit">Save payment settings</button>
    </div>
</form>
@endsection

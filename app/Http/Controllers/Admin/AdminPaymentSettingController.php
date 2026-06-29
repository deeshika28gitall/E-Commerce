<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGatewaySetting;
use App\Services\PaymentGatewaySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPaymentSettingController extends Controller
{
    public function edit(PaymentGatewaySettings $settings): View
    {
        return view('admin.settings.payment', [
            'settings' => $settings->all(),
            'defaultProvider' => $settings->defaultProvider(),
            'masker' => $settings,
        ]);
    }

    public function update(Request $request, PaymentGatewaySettings $settings): RedirectResponse
    {
        $existing = $settings->all();

        $validated = $request->validate([
            'default_provider' => ['required', Rule::in([
                PaymentGatewaySetting::PROVIDER_COD,
                PaymentGatewaySetting::PROVIDER_STRIPE,
                PaymentGatewaySetting::PROVIDER_RAZORPAY,
            ])],
            'mode' => ['required', Rule::in(['test', 'live'])],
            'cod_enabled' => ['nullable', 'boolean'],
            'stripe_enabled' => ['nullable', 'boolean'],
            'stripe_status' => ['required', Rule::in(['active', 'inactive'])],
            'stripe_public_key' => ['nullable', 'string', 'max:255', 'starts_with:pk_'],
            'stripe_secret_key' => ['nullable', 'string', 'max:255', 'starts_with:sk_'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:255'],
            'stripe_currency' => ['required', 'string', 'size:3'],
            'razorpay_enabled' => ['nullable', 'boolean'],
            'razorpay_status' => ['required', Rule::in(['active', 'inactive'])],
            'razorpay_public_key' => ['nullable', 'string', 'max:255', 'starts_with:rzp_'],
            'razorpay_secret_key' => ['nullable', 'string', 'max:255'],
            'razorpay_webhook_secret' => ['nullable', 'string', 'max:255'],
            'razorpay_currency' => ['required', 'string', 'size:3'],
        ]);

        $stripeEnabled = $request->boolean('stripe_enabled') && $validated['stripe_status'] === 'active';
        $razorpayEnabled = $request->boolean('razorpay_enabled') && $validated['razorpay_status'] === 'active';
        $stripeExisting = $existing->get(PaymentGatewaySetting::PROVIDER_STRIPE);
        $razorpayExisting = $existing->get(PaymentGatewaySetting::PROVIDER_RAZORPAY);

        if ($stripeEnabled) {
            $request->validate([
                'stripe_public_key' => ['required', 'string', 'starts_with:pk_'],
            ]);

            if (! $request->filled('stripe_secret_key') && blank($stripeExisting?->secret_key)) {
                return back()->withInput()->withErrors(['stripe_secret_key' => 'Stripe secret key is required when Stripe is enabled.']);
            }
        }

        if ($razorpayEnabled) {
            $request->validate([
                'razorpay_public_key' => ['required', 'string', 'starts_with:rzp_'],
            ]);

            if (! $request->filled('razorpay_secret_key') && blank($razorpayExisting?->secret_key)) {
                return back()->withInput()->withErrors(['razorpay_secret_key' => 'Razorpay key secret is required when Razorpay is enabled.']);
            }
        }

        PaymentGatewaySetting::updateOrCreate(
            ['provider' => PaymentGatewaySetting::PROVIDER_COD],
            [
                'mode' => $validated['mode'],
                'is_enabled' => $request->boolean('cod_enabled'),
                'status' => $request->boolean('cod_enabled') ? 'active' : 'inactive',
                'currency' => 'INR',
                'extra_data' => ['default_provider' => $validated['default_provider']],
            ]
        );

        PaymentGatewaySetting::updateOrCreate(
            ['provider' => PaymentGatewaySetting::PROVIDER_STRIPE],
            [
                'mode' => $validated['mode'],
                'is_enabled' => $request->boolean('stripe_enabled'),
                'status' => $validated['stripe_status'],
                'public_key' => trim((string) ($validated['stripe_public_key'] ?? '')),
                'secret_key' => $request->filled('stripe_secret_key') ? $validated['stripe_secret_key'] : $stripeExisting?->secret_key,
                'webhook_secret' => $request->filled('stripe_webhook_secret') ? $validated['stripe_webhook_secret'] : $stripeExisting?->webhook_secret,
                'currency' => strtoupper($validated['stripe_currency']),
            ]
        );

        PaymentGatewaySetting::updateOrCreate(
            ['provider' => PaymentGatewaySetting::PROVIDER_RAZORPAY],
            [
                'mode' => $validated['mode'],
                'is_enabled' => $request->boolean('razorpay_enabled'),
                'status' => $validated['razorpay_status'],
                'public_key' => trim((string) ($validated['razorpay_public_key'] ?? '')),
                'secret_key' => $request->filled('razorpay_secret_key') ? $validated['razorpay_secret_key'] : $razorpayExisting?->secret_key,
                'webhook_secret' => $request->filled('razorpay_webhook_secret') ? $validated['razorpay_webhook_secret'] : $razorpayExisting?->webhook_secret,
                'currency' => strtoupper($validated['razorpay_currency']),
            ]
        );

        return redirect()
            ->route('admin.settings.payment.edit')
            ->with('admin_success', 'Payment settings saved successfully.');
    }
}

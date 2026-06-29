<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGatewaySetting;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaymentAttemptService
{
    public function __construct(
        private readonly PaymentGatewaySettings $settings,
        private readonly InventoryService $inventory,
        private readonly StripePaymentService $stripe,
        private readonly RazorpayPaymentService $razorpay,
    ) {
    }

    /**
     * @return array{type:string,payment:Payment,url?:string,razorpay_order?:array<string,mixed>,key_id?:string}
     */
    public function begin(Order $order, string $provider): array
    {
        $order->loadMissing(['items.variant.product']);

        if ($order->payment_status === Payment::STATUS_PAID) {
            throw new RuntimeException('This order has already been paid.');
        }

        if (! in_array($provider, [PaymentGatewaySetting::PROVIDER_STRIPE, PaymentGatewaySetting::PROVIDER_RAZORPAY], true)) {
            throw new RuntimeException('Unsupported online payment provider.');
        }

        $gateway = $this->settings->for($provider);

        if (! $gateway->isCustomerAvailable()) {
            throw new RuntimeException('Selected payment provider is not available.');
        }

        $this->inventory->redeductRestoredOrder($order);

        $payment = $order->payments()->create([
            'provider' => $provider,
            'payment_method' => $this->settings->label($provider),
            'amount' => $order->total_amount,
            'currency' => strtoupper($gateway->currency ?: 'INR'),
            'status' => Payment::STATUS_PENDING,
            'raw_response' => [
                'attempt_started_at' => now()->toIso8601String(),
                'order_payment_status' => $order->payment_status,
            ],
        ]);

        $order->forceFill([
            'payment_provider' => $provider,
            'payment_status' => Payment::STATUS_PENDING,
        ])->save();

        Log::info('Payment attempt started.', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'provider' => $provider,
            'amount' => (float) $payment->amount,
        ]);

        if ($provider === PaymentGatewaySetting::PROVIDER_STRIPE) {
            $session = $this->stripe->createCheckoutSession($order, $payment);
            $payment->update([
                'provider_order_id' => $session['id'] ?? null,
                'provider_payment_id' => $session['payment_intent'] ?? null,
                'raw_response' => $this->mergeRaw($payment, ['stripe_session' => $session]),
            ]);

            if (blank($session['url'] ?? null)) {
                $payment->forceFill([
                    'status' => Payment::STATUS_FAILED,
                    'failed_at' => now(),
                ])->save();

                throw new RuntimeException('Stripe did not return a checkout URL.');
            }

            return [
                'type' => 'redirect',
                'payment' => $payment->refresh(),
                'url' => (string) ($session['url'] ?? ''),
            ];
        }

        $razorpayOrder = $this->razorpay->createOrder($order, $payment);
        $payment->update([
            'provider_order_id' => $razorpayOrder['id'] ?? null,
            'raw_response' => $this->mergeRaw($payment, ['razorpay_order' => $razorpayOrder]),
        ]);

        if (blank($razorpayOrder['id'] ?? null)) {
            $payment->forceFill([
                'status' => Payment::STATUS_FAILED,
                'failed_at' => now(),
            ])->save();

            throw new RuntimeException('Razorpay did not return an order ID.');
        }

        return [
            'type' => 'razorpay',
            'payment' => $payment->refresh(),
            'razorpay_order' => $razorpayOrder,
            'key_id' => (string) $gateway->public_key,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function mergeRaw(Payment $payment, array $payload): array
    {
        return array_merge($payment->raw_response ?? [], $payload);
    }
}

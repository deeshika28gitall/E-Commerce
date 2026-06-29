<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGatewaySetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class RazorpayPaymentService
{
    public function __construct(
        private readonly PaymentGatewaySettings $settings,
    ) {
    }

    public function createOrder(Order $order, Payment $payment): array
    {
        $setting = $this->settings->for(PaymentGatewaySetting::PROVIDER_RAZORPAY);

        if (! $setting->isCustomerAvailable()) {
            throw new RuntimeException('Razorpay is not configured.');
        }

        Log::info('Starting Razorpay order.', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
        ]);

        $response = Http::withBasicAuth((string) $setting->public_key, (string) $setting->secret_key)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $this->minorAmount($payment->amount),
                'currency' => strtoupper($payment->currency),
                'receipt' => $order->order_number,
                'notes' => [
                    'order_id' => (string) $order->id,
                    'payment_id' => (string) $payment->id,
                ],
            ]);

        if (! $response->successful()) {
            Log::warning('Razorpay order request failed.', [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new RuntimeException('Razorpay checkout could not be started.');
        }

        Log::info('Razorpay order created.', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'razorpay_order_id' => $response->json('id'),
        ]);

        return $response->json();
    }

    public function retrievePayment(string $paymentId): array
    {
        $setting = $this->settings->for(PaymentGatewaySetting::PROVIDER_RAZORPAY);

        if (! $setting->hasCompleteKeys()) {
            throw new RuntimeException('Razorpay is not configured.');
        }

        $response = Http::withBasicAuth((string) $setting->public_key, (string) $setting->secret_key)
            ->get('https://api.razorpay.com/v1/payments/' . urlencode($paymentId));

        if (! $response->successful()) {
            throw new RuntimeException('Razorpay payment could not be verified.');
        }

        return $response->json();
    }

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) $this->settings->for(PaymentGatewaySetting::PROVIDER_RAZORPAY)->secret_key;

        if ($secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) $this->settings->for(PaymentGatewaySetting::PROVIDER_RAZORPAY)->webhook_secret;

        if ($secret === '' || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }

    private function minorAmount(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public function paymentMatches(Payment $payment, array $gatewayPayment): bool
    {
        return (int) ($gatewayPayment['amount'] ?? -1) === $this->minorAmount($payment->amount)
            && strtoupper((string) ($gatewayPayment['currency'] ?? '')) === strtoupper($payment->currency);
    }
}

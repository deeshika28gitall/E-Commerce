<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGatewaySetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class StripePaymentService
{
    public function __construct(
        private readonly PaymentGatewaySettings $settings,
    ) {
    }

    public function createCheckoutSession(Order $order, Payment $payment): array
    {
        $setting = $this->settings->for(PaymentGatewaySetting::PROVIDER_STRIPE);

        if (! $setting->isCustomerAvailable()) {
            throw new RuntimeException('Stripe is not configured.');
        }

        Log::info('Starting Stripe checkout session.', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
        ]);

        $response = Http::asForm()
            ->withToken((string) $setting->secret_key)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'client_reference_id' => $order->order_number,
                'success_url' => route('payment.stripe.success', ['payment' => $payment->id]) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payment.stripe.cancel', ['payment' => $payment->id]),
                'payment_intent_data[metadata][order_id]' => (string) $order->id,
                'payment_intent_data[metadata][payment_id]' => (string) $payment->id,
                'metadata[order_id]' => (string) $order->id,
                'metadata[payment_id]' => (string) $payment->id,
                'line_items[0][price_data][currency]' => strtolower($payment->currency),
                'line_items[0][price_data][product_data][name]' => 'Aaranya order ' . $order->order_number,
                'line_items[0][price_data][unit_amount]' => $this->minorAmount($payment->amount, $payment->currency),
                'line_items[0][quantity]' => 1,
                'customer_email' => $order->customer_email,
            ]);

        if (! $response->successful()) {
            Log::warning('Stripe checkout session request failed.', [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new RuntimeException('Stripe checkout could not be started.');
        }

        Log::info('Stripe checkout session created.', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'stripe_session_id' => $response->json('id'),
        ]);

        return $response->json();
    }

    public function retrieveSession(string $sessionId): array
    {
        $setting = $this->settings->for(PaymentGatewaySetting::PROVIDER_STRIPE);

        if (! $setting->hasCompleteKeys()) {
            throw new RuntimeException('Stripe is not configured.');
        }

        try {
            $response = Http::withToken((string) $setting->secret_key)
                ->get('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionId))
                ->throw();
        } catch (ConnectionException $exception) {
            Log::error('Stripe session verification connection failed.', [
                'stripe_session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Stripe API connection failed: ' . $exception->getMessage(), previous: $exception);
        } catch (RequestException $exception) {
            Log::error('Stripe session verification request failed.', [
                'stripe_session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'status' => $exception->response?->status(),
                'response' => $exception->response?->json(),
            ]);

            throw new RuntimeException('Stripe session could not be verified: ' . $exception->getMessage(), previous: $exception);
        } catch (Throwable $exception) {
            Log::error('Stripe session verification failed unexpectedly.', [
                'stripe_session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Stripe session verification failed unexpectedly: ' . $exception->getMessage(), previous: $exception);
        }

        return $response->json();
    }

    public function sessionMatchesPayment(array $session, Payment $payment): bool
    {
        $amountTotal = (int) ($session['amount_total'] ?? -1);
        $currency = strtoupper((string) ($session['currency'] ?? ''));

        return $amountTotal === $this->minorAmount($payment->amount, $payment->currency)
            && $currency === strtoupper($payment->currency);
    }

    public function payloadMatchesPayment(array $payload, Payment $payment): bool
    {
        $amount = $payload['amount_total']
            ?? $payload['amount_received']
            ?? $payload['amount']
            ?? null;

        if ($amount === null) {
            return true;
        }

        $currency = strtoupper((string) ($payload['currency'] ?? ''));

        return (int) $amount === $this->minorAmount($payment->amount, $payment->currency)
            && $currency === strtoupper($payment->currency);
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) $this->settings->for(PaymentGatewaySetting::PROVIDER_STRIPE)->webhook_secret;

        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't') {
                $timestamp = $value;
            }

            if ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! $timestamp || $signatures === []) {
            return false;
        }

        $signedPayload = $timestamp . '.' . $payload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function minorAmount(mixed $amount, string $currency): int
    {
        $zeroDecimal = in_array(strtoupper($currency), ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'], true);

        return $zeroDecimal ? (int) round((float) $amount) : (int) round((float) $amount * 100);
    }
}

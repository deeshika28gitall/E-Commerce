<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\PaymentGatewaySetting;
use App\Services\PaymentProcessor;
use App\Services\StripePaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AdminPaymentController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.payments.index', [
            'payments' => $this->query($request)
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'filters' => $request->only(['search', 'provider', 'status']),
            'providers' => $this->providers(),
            'statuses' => Payment::statuses(),
        ]);
    }

    public function show(Payment $payment): View
    {
        return view('admin.payments.show', [
            'payment' => $payment->load([
                'order.user',
                'order.address',
                'events' => fn ($query) => $query->latest(),
                'refunds' => fn ($query) => $query->latest(),
                'refunds.creator',
            ]),
        ]);
    }

    public function refund(Request $request, Payment $payment, PaymentProcessor $processor): RedirectResponse
    {
        $payment->load('refunds');
        $remaining = max(0, round((float) $payment->amount - (float) $payment->refunds->sum('amount'), 2));

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $remaining],
            'refund_reference' => ['required', 'string', 'max:191'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($payment->status !== Payment::STATUS_PAID && ! $payment->isRefunded()) {
            return back()->with('admin_error', 'Only paid payments can be refunded.');
        }

        $processor->recordRefund(
            $payment,
            (float) $validated['amount'],
            $validated['refund_reference'],
            $validated['reason'] ?? null,
            auth()->id()
        );

        return back()->with('admin_success', 'Refund recorded and payment status updated.');
    }

    public function verifyStripe(Payment $payment, StripePaymentService $stripe, PaymentProcessor $processor): RedirectResponse
    {
        $payment->loadMissing('order');

        if ($payment->provider !== PaymentGatewaySetting::PROVIDER_STRIPE) {
            return back()->with('admin_error', 'Only Stripe payments can be verified with this action.');
        }

        if ($payment->status === Payment::STATUS_PAID || $payment->order?->payment_status === Payment::STATUS_PAID) {
            return back()->with('admin_success', 'This Stripe payment is already marked as paid.');
        }

        $sessionId = trim((string) $payment->provider_order_id);

        if ($sessionId === '') {
            return back()->with('admin_error', 'No Stripe Checkout session ID is available for this payment.');
        }

        try {
            $session = $stripe->retrieveSession($sessionId);
        } catch (RuntimeException $exception) {
            $this->recordManualPaymentEvent($payment, PaymentEvent::STATUS_FAILED, 'Admin Stripe verification failed: ' . $exception->getMessage(), [
                'session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'source' => 'admin_retry',
            ]);

            Log::warning('Admin Stripe payment verification failed.', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'stripe_session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return back()->with('admin_error', 'Payment verification could not be completed right now. Please contact support or retry verification.');
        } catch (Throwable $exception) {
            $this->recordManualPaymentEvent($payment, PaymentEvent::STATUS_FAILED, 'Admin Stripe verification failed unexpectedly: ' . $exception->getMessage(), [
                'session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'source' => 'admin_retry',
            ]);

            Log::warning('Admin Stripe payment verification failed unexpectedly.', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'stripe_session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return back()->with('admin_error', 'Payment verification could not be completed right now. Please contact support or retry verification.');
        }

        if (($session['payment_status'] ?? null) !== 'paid') {
            $this->recordManualPaymentEvent($payment, PaymentEvent::STATUS_SKIPPED, 'Stripe session is not paid yet.', [
                'session_id' => $sessionId,
                'payment_status' => $session['payment_status'] ?? null,
                'source' => 'admin_retry',
            ]);

            return back()->with('admin_warning', 'Stripe payment is still pending gateway confirmation.');
        }

        if (! $stripe->sessionMatchesPayment($session, $payment)) {
            $processor->markFailed($payment, [
                'verification_error' => 'Stripe amount or currency mismatch.',
                'stripe_session' => $session,
                'source' => 'admin_retry',
            ]);

            $this->recordManualPaymentEvent($payment, PaymentEvent::STATUS_FAILED, 'Amount or currency mismatch.', [
                'session_id' => $sessionId,
                'stripe_session' => $session,
                'source' => 'admin_retry',
            ]);

            return back()->with('admin_error', 'Stripe payment could not be verified because the amount or currency did not match.');
        }

        $payment->forceFill([
            'provider_order_id' => $session['id'] ?? $payment->provider_order_id,
            'provider_payment_id' => $session['payment_intent'] ?? $payment->provider_payment_id,
        ])->save();

        $processor->markPaid($payment, array_merge($session, ['source' => 'admin_retry']));
        $this->recordManualPaymentEvent($payment, PaymentEvent::STATUS_PROCESSED, 'Stripe payment verified by admin retry.', [
            'session_id' => $sessionId,
            'payment_intent' => $session['payment_intent'] ?? null,
            'source' => 'admin_retry',
        ]);

        return back()->with('admin_success', 'Stripe payment verified and marked as paid.');
    }

    public function export(Request $request)
    {
        $filename = 'payments-' . now()->format('Ymd-His') . '.csv';
        $payments = $this->query($request)->latest()->get();

        return Response::streamDownload(function () use ($payments): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Payment ID', 'Order Number', 'Customer', 'Gateway', 'Transaction ID', 'Amount', 'Currency', 'Status', 'Created At', 'Paid At']);

            foreach ($payments as $payment) {
                fputcsv($handle, [
                    $payment->id,
                    $payment->order?->order_number,
                    $payment->order?->customer_email,
                    $payment->provider,
                    $payment->provider_payment_id ?: $payment->provider_order_id,
                    $payment->amount,
                    $payment->currency,
                    $payment->status,
                    optional($payment->created_at)->toDateTimeString(),
                    optional($payment->paid_at)->toDateTimeString(),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function query(Request $request): Builder
    {
        $search = trim((string) $request->query('search', ''));
        $provider = (string) $request->query('provider', 'all');
        $status = (string) $request->query('status', 'all');

        return Payment::query()
            ->with('order')
            ->when($provider !== 'all', fn (Builder $query) => $query->where('provider', $provider))
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('provider_payment_id', 'like', "%{$search}%")
                        ->orWhere('provider_order_id', 'like', "%{$search}%")
                        ->orWhereHas('order', function (Builder $orderQuery) use ($search): void {
                            $orderQuery->where('order_number', 'like', "%{$search}%")
                                ->orWhere('customer_email', 'like', "%{$search}%")
                                ->orWhere('customer_phone', 'like', "%{$search}%");
                        });
                });
            });
    }

    private function providers(): array
    {
        return [
            'all' => 'All gateways',
            PaymentGatewaySetting::PROVIDER_COD => 'Cash on Delivery',
            PaymentGatewaySetting::PROVIDER_STRIPE => 'Stripe',
            PaymentGatewaySetting::PROVIDER_RAZORPAY => 'Razorpay',
        ];
    }

    private function recordManualPaymentEvent(Payment $payment, string $status, string $message, array $payload = []): PaymentEvent
    {
        $payload['manual_event_id'] = (string) \Illuminate\Support\Str::uuid();

        return PaymentEvent::create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'provider' => PaymentGatewaySetting::PROVIDER_STRIPE,
            'event_id' => null,
            'event_type' => 'checkout.session.retrieve',
            'payload_hash' => hash('sha256', json_encode($payload)),
            'status' => $status,
            'payload' => $payload,
            'message' => $message,
            'processed_at' => now(),
        ]);
    }
}

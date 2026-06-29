<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentGatewaySetting;
use App\Services\PaymentAttemptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class AccountPaymentController extends Controller
{
    public function index(): View
    {
        $payments = Payment::query()
            ->with('order')
            ->whereHas('order', fn ($query) => $query->where('user_id', auth()->id()))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('account.payments.index', [
            'payments' => $payments,
        ]);
    }

    public function failed(Payment $payment): View
    {
        $this->authorizePayment($payment);

        return view('payments.failed', [
            'payment' => $payment->load('order'),
        ]);
    }

    public function retry(Payment $payment, PaymentAttemptService $attempts): RedirectResponse|View
    {
        $this->authorizePayment($payment);
        $payment->loadMissing('order.items.variant.product');
        $order = $payment->order;

        abort_unless($order, 404);

        if ($order->payment_status === Payment::STATUS_PAID || $payment->status === Payment::STATUS_PAID) {
            return redirect()
                ->route('checkout.success', $order)
                ->with('cart_success', 'This order has already been paid.');
        }

        $provider = $payment->provider;

        if (! in_array($provider, [PaymentGatewaySetting::PROVIDER_STRIPE, PaymentGatewaySetting::PROVIDER_RAZORPAY], true)) {
            return back()->with('cart_error', 'This payment method cannot be retried online.');
        }

        try {
            $attempt = $attempts->begin($order, $provider);

            if ($attempt['type'] === 'redirect') {
                return redirect()->away((string) $attempt['url']);
            }

            return view('payments.razorpay-checkout', [
                'order' => $order->fresh(),
                'payment' => $attempt['payment'],
                'razorpayOrder' => $attempt['razorpay_order'],
                'keyId' => $attempt['key_id'],
            ]);
        } catch (RuntimeException $exception) {
            Log::warning('Payment retry could not be started.', [
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'provider' => $provider,
                'message' => $exception->getMessage(),
            ]);

            return back()->with('cart_error', 'Payment retry could not be started. Please contact support or try again later.');
        }
    }

    private function authorizePayment(Payment $payment): void
    {
        $payment->loadMissing('order');

        abort_unless($payment->order && (int) $payment->order->user_id === auth()->id(), 403);
    }
}

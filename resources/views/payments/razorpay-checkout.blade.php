@extends('layouts.app')

@section('page_title', 'Complete Razorpay Payment | Aaranya Fashion')
@section('meta_description', 'Complete your Aaranya payment securely with Razorpay.')

@section('content')
<section class="container py-4 py-lg-5">
    <div class="soft-card p-4 p-lg-5">
        <span class="section-kicker">Secure payment</span>
        <h1 class="section-title mb-3">Complete your Razorpay payment</h1>
        <p class="meta-note mb-4">Order {{ $order->order_number }} is ready. Razorpay Checkout will open automatically.</p>

        <button class="btn btn-brand rounded-pill px-4" type="button" data-razorpay-open>Pay ₹{{ number_format((float) $payment->amount, 0) }}</button>
        <button class="btn btn-outline-dark rounded-pill px-4 ms-2" type="button" data-razorpay-cancel>Cancel</button>

        <form method="POST" action="{{ route('payment.razorpay.verify') }}" data-razorpay-verify-form>
            @csrf
            <input type="hidden" name="payment_id" value="{{ $payment->id }}">
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_order_id">
            <input type="hidden" name="razorpay_signature">
        </form>
    </div>
</section>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-razorpay-verify-form]');
        const openButton = document.querySelector('[data-razorpay-open]');
        const cancelButton = document.querySelector('[data-razorpay-cancel]');
        const cancelPayment = async () => {
            try {
                const response = await fetch(@json(route('payment.razorpay.cancel', $payment)), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                });
                const payload = await response.json();
                window.location.href = payload.redirect_url || @json(route('payment.failed', $payment));
            } catch (error) {
                window.location.href = @json(route('payment.failed', $payment));
            }
        };

        const options = {
            key: @json($keyId),
            amount: @json($razorpayOrder['amount'] ?? 0),
            currency: @json($razorpayOrder['currency'] ?? $payment->currency),
            name: @json(config('app.name', 'Aaranya')),
            description: @json('Order ' . $order->order_number),
            order_id: @json($payment->provider_order_id),
            prefill: {
                name: @json($order->customer_name),
                email: @json($order->customer_email),
                contact: @json($order->customer_phone),
            },
            handler(response) {
                form.querySelector('input[name="razorpay_payment_id"]').value = response.razorpay_payment_id || '';
                form.querySelector('input[name="razorpay_order_id"]').value = response.razorpay_order_id || '';
                form.querySelector('input[name="razorpay_signature"]').value = response.razorpay_signature || '';
                form.submit();
            },
            modal: {
                ondismiss() {
                    cancelPayment();
                },
            },
            theme: {
                color: '#7a4b2a',
            },
        };

        const openCheckout = () => {
            openButton.disabled = true;
            openButton.textContent = 'Opening Razorpay...';
            const checkout = new Razorpay(options);
            checkout.open();
        };

        openButton.addEventListener('click', openCheckout);
        cancelButton?.addEventListener('click', cancelPayment);
        openCheckout();
    });
</script>
@endsection

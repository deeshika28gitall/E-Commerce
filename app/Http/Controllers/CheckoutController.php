<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\InventoryLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\PaymentGatewaySetting;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\InventoryService;
use App\Services\OrderNotificationService;
use App\Services\PaymentAttemptService;
use App\Services\PaymentGatewaySettings;
use App\Services\PaymentProcessor;
use App\Services\RazorpayPaymentService;
use App\Services\StockReservationService;
use App\Services\StripePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function show(CartService $cart, PaymentGatewaySettings $paymentSettings, CouponService $coupons): View|RedirectResponse
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('cart_warning', 'Your cart is empty. Add a product before checkout.');
        }

        $savedAddresses = collect();
        $selectedAddress = null;

        if (auth()->check()) {
            $savedAddresses = Address::query()
                ->where('user_id', auth()->id())
                ->orderByDesc('is_default')
                ->latest()
                ->get();

            $oldAddressId = (int) old('selected_address_id', 0);
            $selectedAddress = $savedAddresses->firstWhere('id', $oldAddressId)
                ?: $savedAddresses->firstWhere('is_default', true)
                ?: $savedAddresses->first();
        }

        $customerInfo = $this->checkoutCustomerInfo($selectedAddress);
        $couponQuote = $coupons->quote($items, auth()->user());
        $couponOptions = $coupons->checkoutOptions($items, auth()->user());

        return view('checkout.show', [
            'items' => $items,
            'subtotal' => $cart->subtotal(),
            'discountAmount' => $couponQuote['discount_amount'],
            'shippingAmount' => $couponQuote['shipping_amount'],
            'total' => $couponQuote['total'],
            'couponQuote' => $couponQuote,
            'couponOptions' => $couponOptions,
            'suggestedCouponCode' => $coupons->suggestedCode(),
            'savedAddresses' => $savedAddresses,
            'selectedAddress' => $selectedAddress,
            'customerInfo' => $customerInfo,
            'paymentMethods' => $paymentSettings->customerMethods(),
        ]);
    }

    public function placeOrder(
        Request $request,
        CartService $cart,
        CouponService $coupons,
        OrderNotificationService $notifications,
        PaymentGatewaySettings $paymentSettings,
        InventoryService $inventory,
        StockReservationService $reservations,
        PaymentAttemptService $paymentAttempts
    ): RedirectResponse|View
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('cart_warning', 'Your cart is empty. Add a product before checkout.');
        }

        $availableMethods = $paymentSettings->customerMethods();
        $availableProviders = $availableMethods->pluck('provider')->all();
        $paymentMethod = $request->route('forcedPaymentMethod')
            ?: $request->input('payment_method')
            ?: ($availableMethods->firstWhere('is_default', true)['provider'] ?? PaymentGatewaySetting::PROVIDER_COD);

        if (! in_array($paymentMethod, $availableProviders, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Please choose an available payment method.',
            ]);
        }

        $phoneRules = ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s()]{7,15}$/'];

        if (auth()->check()) {
            $phoneRules[] = Rule::unique('users', 'mobile')->ignore(auth()->id());
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:191'],
            'customer_email' => ['required', 'email', 'max:191'],
            'customer_phone' => $phoneRules,
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'address_mode' => ['nullable', 'string', 'in:selected,update,new'],
            'selected_address_id' => ['nullable', 'integer'],
            'set_as_default' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', Rule::in($availableProviders)],
        ]);

        if (auth()->check()) {
            $validated['customer_email'] = auth()->user()->email;
        }

        $reservations->reserveCart($items, auth()->id(), session()->getId());
        $order = $this->createOrderFromCart($validated, $items, $cart, $coupons, $paymentMethod, $inventory);
        $reservations->convertForOrder($order);
        if ($paymentMethod === PaymentGatewaySetting::PROVIDER_COD) {
            $this->createPaymentForOrder($order, $paymentMethod, $paymentSettings);
            session()->put('order_success_id', $order->id);
            $notifications->send($order, 'placed');

            return redirect()
                ->route('checkout.success', $order)
                ->with('cart_success', 'Your order has been placed successfully.')
                ->with('order_confirmation_modal', true);
        }

        try {
            $attempt = $paymentAttempts->begin($order, $paymentMethod);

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
            $order->update(['payment_status' => Payment::STATUS_FAILED]);
            $inventory->restoreForOrder($order->fresh(['items.variant']));

            Log::warning('Online checkout start failed.', [
                'order_id' => $order->id,
                'provider' => $paymentMethod,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('cart.index')
                ->with('cart_error', 'Online payment could not be started. Please contact support or try another payment method.');
        }
    }

    public function success(Order $order): View
    {
        $canViewGuestOrder = ! $order->user_id && (int) session('order_success_id') === (int) $order->id;

        if ($order->user_id && auth()->id() !== (int) $order->user_id && ! auth()->user()?->is_admin) {
            abort(403);
        }

        if (! $order->user_id && ! $canViewGuestOrder && ! auth()->user()?->is_admin) {
            abort(403);
        }

        $order->load(['address', 'items', 'latestPayment']);

        return view('checkout.success', [
            'order' => $order,
        ]);
    }

    public function stripeSuccess(Request $request, Payment $payment, StripePaymentService $stripe, PaymentProcessor $processor): RedirectResponse
    {
        $this->authorizePaymentOrder($payment);
        $sessionId = trim((string) $request->query('session_id', ''));

        if ($sessionId === '') {
            return redirect()->route('cart.index')->with('cart_error', 'Stripe payment could not be verified.');
        }

        if ($payment->status === Payment::STATUS_PAID && $payment->order?->payment_status === Payment::STATUS_PAID) {
            session()->put('order_success_id', $payment->order_id);

            return redirect()
                ->route('checkout.success', $payment->order)
                ->with('cart_success', 'This payment has already been verified.');
        }

        try {
            $session = $stripe->retrieveSession($sessionId);
        } catch (RuntimeException $exception) {
            $this->recordManualPaymentEvent(
                $payment,
                PaymentGatewaySetting::PROVIDER_STRIPE,
                'checkout.session.retrieve',
                PaymentEvent::STATUS_FAILED,
                'Stripe success verification failed: ' . $exception->getMessage(),
                [
                    'session_id' => $sessionId,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ],
            );

            Log::warning('Stripe success verification failed.', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'stripe_session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('payment.failed', $payment)
                ->with('cart_warning', 'Payment verification could not be completed right now. Please contact support or retry verification.')
                ->with('payment_status_message', 'Payment verification could not be completed right now. Please contact support or retry verification.');
        } catch (Throwable $exception) {
            $this->recordManualPaymentEvent(
                $payment,
                PaymentGatewaySetting::PROVIDER_STRIPE,
                'checkout.session.retrieve',
                PaymentEvent::STATUS_FAILED,
                'Stripe success verification failed unexpectedly: ' . $exception->getMessage(),
                [
                    'session_id' => $sessionId,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ],
            );

            Log::warning('Stripe success verification failed unexpectedly.', [
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'stripe_session_id' => $sessionId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('payment.failed', $payment)
                ->with('cart_warning', 'Payment verification could not be completed right now. Please contact support or retry verification.')
                ->with('payment_status_message', 'Payment verification could not be completed right now. Please contact support or retry verification.');
        }

        if (($session['payment_status'] ?? null) !== 'paid') {
            return redirect()->route('cart.index')->with('cart_warning', 'Stripe payment is still pending.');
        }

        if (! $stripe->sessionMatchesPayment($session, $payment)) {
            Log::warning('Stripe session amount mismatch.', [
                'payment_id' => $payment->id,
                'session_id' => $sessionId,
                'session_amount' => $session['amount_total'] ?? null,
                'session_currency' => $session['currency'] ?? null,
            ]);
            $processor->markFailed($payment, ['verification_error' => 'Stripe amount or currency mismatch.', 'stripe_session' => $session]);

            return redirect()->route('payment.failed', $payment)->with('cart_error', 'Stripe payment could not be verified.');
        }

        $payment->forceFill([
            'provider_order_id' => $session['id'] ?? $payment->provider_order_id,
            'provider_payment_id' => $session['payment_intent'] ?? $payment->provider_payment_id,
        ])->save();

        $processor->markPaid($payment, $session);
        session()->put('order_success_id', $payment->order_id);

        return redirect()
            ->route('checkout.success', $payment->order)
            ->with('cart_success', 'Payment received successfully.')
            ->with('order_confirmation_modal', true);
    }

    public function stripeCancel(Payment $payment, PaymentProcessor $processor): RedirectResponse
    {
        $this->authorizePaymentOrder($payment);
        $processor->markCancelled($payment, ['cancelled_by_customer' => true]);

        return redirect()->route('payment.failed', $payment)->with('cart_warning', 'Stripe payment was cancelled.');
    }

    public function razorpayVerify(Request $request, RazorpayPaymentService $razorpay, PaymentProcessor $processor): RedirectResponse
    {
        $validated = $request->validate([
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'razorpay_payment_id' => ['required', 'string', 'max:191'],
            'razorpay_order_id' => ['required', 'string', 'max:191'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $payment = Payment::query()->with('order')->findOrFail($validated['payment_id']);
        $this->authorizePaymentOrder($payment);

        if ($payment->provider_order_id !== $validated['razorpay_order_id']) {
            $processor->markFailed($payment, ['verification_error' => 'Razorpay order mismatch.']);

            return redirect()->route('cart.index')->with('cart_error', 'Razorpay payment could not be verified.');
        }

        if (! $razorpay->verifyPaymentSignature($validated['razorpay_order_id'], $validated['razorpay_payment_id'], $validated['razorpay_signature'])) {
            $processor->markFailed($payment, ['verification_error' => 'Invalid Razorpay signature.']);

            return redirect()->route('payment.failed', $payment)->with('cart_error', 'Razorpay payment could not be verified.');
        }

        try {
            $gatewayPayment = $razorpay->retrievePayment($validated['razorpay_payment_id']);
        } catch (RuntimeException $exception) {
            Log::warning('Razorpay payment fetch failed after signature verification.', [
                'payment_id' => $payment->id,
                'razorpay_payment_id' => $validated['razorpay_payment_id'],
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('payment.failed', $payment)->with('cart_warning', 'Razorpay payment is pending gateway confirmation.');
        }

        if (! $razorpay->paymentMatches($payment, $gatewayPayment)) {
            $processor->markFailed($payment, ['verification_error' => 'Razorpay amount or currency mismatch.', 'gateway_payment' => $gatewayPayment]);

            return redirect()->route('payment.failed', $payment)->with('cart_error', 'Razorpay payment could not be verified.');
        }

        if (($gatewayPayment['status'] ?? null) !== 'captured') {
            $payment->forceFill([
                'provider_payment_id' => $validated['razorpay_payment_id'],
                'provider_signature' => $validated['razorpay_signature'],
                'raw_response' => array_merge($payment->raw_response ?? [], ['razorpay_payment' => $gatewayPayment]),
            ])->save();

            return redirect()->route('payment.failed', $payment)->with('cart_warning', 'Razorpay payment is pending gateway confirmation.');
        }

        $payment->forceFill([
            'provider_payment_id' => $validated['razorpay_payment_id'],
            'provider_signature' => $validated['razorpay_signature'],
            'raw_response' => array_merge($payment->raw_response ?? [], ['razorpay_payment' => $gatewayPayment]),
        ])->save();

        $processor->markPaid($payment, array_merge($validated, ['gateway_payment' => $gatewayPayment]));
        session()->put('order_success_id', $payment->order_id);

        return redirect()
            ->route('checkout.success', $payment->order)
            ->with('cart_success', 'Payment received successfully.')
            ->with('order_confirmation_modal', true);
    }

    public function razorpayCancel(Payment $payment, PaymentProcessor $processor): \Illuminate\Http\JsonResponse
    {
        $this->authorizePaymentOrder($payment);
        $processor->markCancelled($payment, ['cancelled_by_customer' => true, 'source' => 'razorpay_modal']);

        return response()->json([
            'redirect_url' => route('payment.failed', $payment),
        ]);
    }

    public function stripeWebhook(Request $request, StripePaymentService $stripe, PaymentProcessor $processor): \Illuminate\Http\JsonResponse
    {
        $payload = $request->getContent();
        $event = json_decode($payload, true);
        $type = is_array($event) ? (string) ($event['type'] ?? '') : '';
        $object = data_get($event, 'data.object', []);
        $payment = $this->paymentFromGatewayPayload(PaymentGatewaySetting::PROVIDER_STRIPE, is_array($object) ? $object : []);
        $paymentEvent = $this->recordPaymentEvent(PaymentGatewaySetting::PROVIDER_STRIPE, is_array($event) ? $event : [], $payload, $payment, $type);

        Log::info('Stripe webhook received.', [
            'event_id' => $paymentEvent->event_id,
            'event_type' => $type,
            'payment_id' => $payment?->id,
            'event_status' => $paymentEvent->status,
        ]);

        if ($paymentEvent->status === PaymentEvent::STATUS_DUPLICATE) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        if (! $stripe->verifyWebhookSignature($payload, $request->header('Stripe-Signature'))) {
            Log::warning('Stripe webhook skipped because signature verification failed or secret is missing.');
            $paymentEvent->update([
                'status' => PaymentEvent::STATUS_FAILED,
                'message' => 'Signature verification failed.',
                'processed_at' => now(),
            ]);

            return response()->json(['received' => true], 202);
        }

        if ($payment && in_array($type, ['checkout.session.completed', 'payment_intent.succeeded'], true)) {
            if (! $stripe->payloadMatchesPayment($object, $payment)) {
                $processor->markFailed($payment, is_array($event) ? $event : []);
                $paymentEvent->update([
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'status' => PaymentEvent::STATUS_FAILED,
                    'message' => 'Amount or currency mismatch.',
                    'processed_at' => now(),
                ]);

                return response()->json(['received' => true], 202);
            }

            $payment->forceFill([
                'provider_order_id' => $object['id'] ?? $payment->provider_order_id,
                'provider_payment_id' => $object['payment_intent'] ?? $object['id'] ?? $payment->provider_payment_id,
            ])->save();
            $processor->markPaid($payment, is_array($event) ? $event : []);
        }

        if ($payment && $type === 'payment_intent.payment_failed') {
            $processor->markFailed($payment, is_array($event) ? $event : []);
        }

        if ($payment && $type === 'checkout.session.expired') {
            $processor->markExpired($payment, is_array($event) ? $event : []);
        }

        $paymentEvent->update([
            'payment_id' => $payment?->id,
            'order_id' => $payment?->order_id,
            'status' => $payment ? PaymentEvent::STATUS_PROCESSED : PaymentEvent::STATUS_SKIPPED,
            'message' => $payment ? 'Processed.' : 'No matching payment found.',
            'processed_at' => now(),
        ]);

        return response()->json(['received' => true]);
    }

    public function razorpayWebhook(Request $request, RazorpayPaymentService $razorpay, PaymentProcessor $processor): \Illuminate\Http\JsonResponse
    {
        $payload = $request->getContent();
        $event = json_decode($payload, true);
        $type = is_array($event) ? (string) ($event['event'] ?? '') : '';
        $paymentEntity = data_get($event, 'payload.payment.entity', []);
        $orderEntity = data_get($event, 'payload.order.entity', []);
        $payloadEntity = is_array($paymentEntity) && $paymentEntity !== [] ? $paymentEntity : (is_array($orderEntity) ? $orderEntity : []);
        $payment = $this->paymentFromGatewayPayload(PaymentGatewaySetting::PROVIDER_RAZORPAY, $payloadEntity);
        $paymentEvent = $this->recordPaymentEvent(PaymentGatewaySetting::PROVIDER_RAZORPAY, is_array($event) ? $event : [], $payload, $payment, $type);

        Log::info('Razorpay webhook received.', [
            'event_id' => $paymentEvent->event_id,
            'event_type' => $type,
            'payment_id' => $payment?->id,
            'event_status' => $paymentEvent->status,
        ]);

        if ($paymentEvent->status === PaymentEvent::STATUS_DUPLICATE) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        if (! $razorpay->verifyWebhookSignature($payload, $request->header('X-Razorpay-Signature'))) {
            Log::warning('Razorpay webhook skipped because signature verification failed or secret is missing.');
            $paymentEvent->update([
                'status' => PaymentEvent::STATUS_FAILED,
                'message' => 'Signature verification failed.',
                'processed_at' => now(),
            ]);

            return response()->json(['received' => true], 202);
        }

        if ($payment && in_array($type, ['payment.captured', 'order.paid'], true)) {
            if (is_array($paymentEntity) && $paymentEntity !== [] && ! $razorpay->paymentMatches($payment, $paymentEntity)) {
                $processor->markFailed($payment, is_array($event) ? $event : []);
                $paymentEvent->update([
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'status' => PaymentEvent::STATUS_FAILED,
                    'message' => 'Amount or currency mismatch.',
                    'processed_at' => now(),
                ]);

                return response()->json(['received' => true], 202);
            }

            $payment->forceFill([
                'provider_payment_id' => data_get($paymentEntity, 'id', $payment->provider_payment_id),
                'provider_order_id' => data_get($paymentEntity, 'order_id', data_get($orderEntity, 'id', $payment->provider_order_id)),
            ])->save();
            $processor->markPaid($payment, is_array($event) ? $event : []);
        }

        if ($payment && $type === 'payment.failed') {
            $processor->markFailed($payment, is_array($event) ? $event : []);
        }

        $paymentEvent->update([
            'payment_id' => $payment?->id,
            'order_id' => $payment?->order_id,
            'status' => $payment ? PaymentEvent::STATUS_PROCESSED : PaymentEvent::STATUS_SKIPPED,
            'message' => $payment ? 'Processed.' : 'No matching payment found.',
            'processed_at' => now(),
        ]);

        return response()->json(['received' => true]);
    }

    public function updateCustomerInfo(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:191'],
            'customer_phone' => [
                'required',
                'string',
                'max:15',
                'regex:/^[0-9+\-\s()]{7,15}$/',
                Rule::unique('users', 'mobile')->ignore(auth()->id()),
            ],
        ]);

        $this->saveCustomerProfile($validated);

        return response()->json([
            'message' => 'Customer information saved.',
            'customer' => [
                'name' => auth()->user()->fresh()->display_name,
                'email' => auth()->user()->email,
                'phone' => auth()->user()->fresh()->mobile,
            ],
        ]);
    }

    public function applyCoupon(Request $request, CartService $cart, CouponService $coupons): RedirectResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:100'],
        ]);

        $items = $cart->items();
        $quote = $coupons->quote($items, auth()->user(), $validated['coupon_code']);

        if ($quote['error']) {
            $coupons->forget();

            return back()
                ->withInput()
                ->withErrors(['coupon_code' => $quote['error']]);
        }

        $coupons->apply((string) $quote['code']);

        return back()->with('cart_success', 'Coupon applied successfully.');
    }

    public function removeCoupon(CouponService $coupons): RedirectResponse
    {
        $coupons->forget();

        return back()->with('cart_success', 'Coupon removed.');
    }

    public function rememberCoupon(Request $request, CouponService $coupons, CartService $cart): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:100'],
        ]);

        $code = strtoupper(trim($validated['coupon_code']));
        $cartCount = $cart->count();

        if ($cartCount > 0) {
            $coupons->apply($code);
        } else {
            $coupons->rememberSuggested($code);
        }

        $message = $cartCount > 0
            ? 'Coupon ' . $code . ' applied. Redirecting to checkout.'
            : 'Coupon copied. Add products to use it at checkout.';

        session()->flash('cart_success', $message);

        return response()->json([
            'message' => $message,
            'cart_count' => $cartCount,
            'has_cart' => $cartCount > 0,
            'cart_url' => route('checkout.show'),
            'checkout_url' => route('checkout.show'),
            'shopping_url' => route('offers.index', ['coupon' => $code]),
            'coupon_code' => $code,
            'applied' => $cartCount > 0,
        ]);
    }

    private function createOrderFromCart(array $validated, $items, CartService $cart, CouponService $coupons, string $paymentMethod, InventoryService $inventory): Order
    {
        return DB::transaction(function () use ($validated, $items, $cart, $coupons, $paymentMethod, $inventory): Order {
            $this->saveCustomerProfile($validated);

            $variantIds = $items->pluck('variant_id')->map(fn ($id) => (int) $id)->all();
            $variants = ProductVariant::query()
                ->with('product')
                ->whereIn('id', $variantIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $variant = $variants->get((int) $item['variant_id']);

                if (! $variant || ! $variant->is_active || ! $variant->product || $variant->product->status !== 'active') {
                    throw ValidationException::withMessages([
                        'cart' => $item['name'] . ' is no longer available.',
                    ]);
                }

                $inventory->ensureAvailable($variant, (int) $item['quantity'], $item['name']);
            }

            $subtotal = round($items->sum('line_total'), 2);
            $shippingAmount = 0.0;
            $couponQuote = $coupons->quote($items, auth()->user(), $coupons->appliedCode(), $shippingAmount);

            if ($couponQuote['error'] && $coupons->appliedCode()) {
                throw ValidationException::withMessages([
                    'coupon_code' => $couponQuote['error'],
                ]);
            }

            $discountAmount = (float) $couponQuote['discount_amount'];
            $shippingAmount = (float) $couponQuote['shipping_amount'];
            $totalAmount = (float) $couponQuote['total'];

            $this->saveCustomerAddress($validated);
            $address = Address::create([
                'user_id' => null,
                'full_name' => $validated['customer_name'],
                'phone' => $validated['customer_phone'],
                'address_line_1' => $validated['address_line_1'],
                'address_line_2' => $validated['address_line_2'] ?? null,
                'city' => $validated['city'],
                'state' => $validated['state'],
                'country' => $validated['country'],
                'postal_code' => $validated['postal_code'],
                'is_default' => false,
            ]);

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => auth()->id(),
                'address_id' => $address->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'coupon_code' => $couponQuote['code'],
                'coupon_offer_id' => $couponQuote['coupon']?->id,
                'shipping_amount' => $shippingAmount,
                'total_amount' => $totalAmount,
                'payment_status' => $paymentMethod === PaymentGatewaySetting::PROVIDER_COD ? 'cod_pending' : Payment::STATUS_PENDING,
                'payment_provider' => $paymentMethod,
                'order_status' => Order::STATUS_PENDING,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $variant = $variants->get((int) $item['variant_id']);
                $unitPrice = (float) $item['unit_price'];
                $quantity = (int) $item['quantity'];

                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'],
                    'product_name_snapshot' => $item['name'],
                    'color_snapshot' => $item['color_name'] ?? null,
                    'size_snapshot' => $item['size_label'] ?? null,
                    'sku_snapshot' => $item['sku'] ?? null,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'line_total' => round($unitPrice * $quantity, 2),
                ]);

                $inventory->adjustVariant($variant, InventoryLog::TYPE_ORDER, $quantity, 'Order stock deduction', null, $order);
            }

            $order->forceFill([
                'stock_deducted' => true,
                'stock_deducted_at' => now(),
            ])->save();

            $cart->clear();
            $coupons->clearAll();

            return $order->load(['address', 'items']);
        });
    }

    private function createPaymentForOrder(Order $order, string $paymentMethod, PaymentGatewaySettings $settings): Payment
    {
        $gateway = $settings->for($paymentMethod);

        return $order->payments()->create([
            'provider' => $paymentMethod,
            'payment_method' => $settings->label($paymentMethod),
            'amount' => $order->total_amount,
            'currency' => strtoupper($gateway->currency ?: 'INR'),
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    private function paymentFromGatewayPayload(string $provider, array $payload): ?Payment
    {
        $metadataPaymentId = (int) data_get($payload, 'metadata.payment_id', 0);
        $notesPaymentId = (int) data_get($payload, 'notes.payment_id', 0);

        if ($metadataPaymentId > 0) {
            return Payment::query()->where('provider', $provider)->find($metadataPaymentId);
        }

        if ($notesPaymentId > 0) {
            return Payment::query()->where('provider', $provider)->find($notesPaymentId);
        }

        $providerPaymentId = (string) ($payload['payment_intent'] ?? $payload['id'] ?? '');
        $providerOrderId = (string) ($payload['order_id'] ?? $payload['id'] ?? '');

        return Payment::query()
            ->where('provider', $provider)
            ->where(function ($query) use ($providerPaymentId, $providerOrderId): void {
                if ($providerPaymentId !== '') {
                    $query->orWhere('provider_payment_id', $providerPaymentId);
                }

                if ($providerOrderId !== '') {
                    $query->orWhere('provider_order_id', $providerOrderId);
                }
            })
            ->latest()
            ->first();
    }

    private function recordPaymentEvent(string $provider, array $event, string $payload, ?Payment $payment, ?string $type): PaymentEvent
    {
        $eventId = (string) ($event['id'] ?? data_get($event, 'payload.payment.entity.id', '') ?: '');
        $payloadHash = hash('sha256', $payload);

        $existing = PaymentEvent::query()
            ->where('provider', $provider)
            ->where(function ($query) use ($eventId, $payloadHash): void {
                if ($eventId !== '') {
                    $query->where('event_id', $eventId);
                } else {
                    $query->where('payload_hash', $payloadHash);
                }
            })
            ->first();

        if ($existing) {
            $existing->forceFill([
                'status' => PaymentEvent::STATUS_DUPLICATE,
                'message' => 'Duplicate webhook delivery.',
            ])->save();

            return $existing;
        }

        try {
            return PaymentEvent::create([
                'payment_id' => $payment?->id,
                'order_id' => $payment?->order_id,
                'provider' => $provider,
                'event_id' => $eventId !== '' ? $eventId : null,
                'event_type' => $type,
                'payload_hash' => $payloadHash,
                'status' => PaymentEvent::STATUS_RECEIVED,
                'payload' => $event,
            ]);
        } catch (QueryException) {
            $duplicate = PaymentEvent::query()
                ->where('provider', $provider)
                ->where(function ($query) use ($eventId, $payloadHash): void {
                    if ($eventId !== '') {
                        $query->where('event_id', $eventId);
                    } else {
                        $query->where('payload_hash', $payloadHash);
                    }
                })
                ->firstOrFail()
                ->forceFill([
                    'status' => PaymentEvent::STATUS_DUPLICATE,
                    'message' => 'Duplicate webhook delivery.',
                ]);

            $duplicate->save();

            return $duplicate;
        }
    }

    private function recordManualPaymentEvent(Payment $payment, string $provider, string $type, string $status, string $message, array $payload = []): PaymentEvent
    {
        $payload['manual_event_id'] = (string) \Illuminate\Support\Str::uuid();

        return PaymentEvent::create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'provider' => $provider,
            'event_id' => null,
            'event_type' => $type,
            'payload_hash' => hash('sha256', json_encode($payload)),
            'status' => $status,
            'payload' => $payload,
            'message' => $message,
            'processed_at' => now(),
        ]);
    }

    private function authorizePaymentOrder(Payment $payment): void
    {
        $payment->loadMissing('order');
        $order = $payment->order;

        abort_unless($order, 404);

        if ($order->user_id && auth()->id() !== (int) $order->user_id && ! auth()->user()?->is_admin) {
            abort(403);
        }
    }

    private function checkoutCustomerInfo(?Address $selectedAddress): array
    {
        $user = auth()->user();

        if (! $user) {
            return [
                'name' => '',
                'email' => '',
                'phone' => '',
            ];
        }

        $latestAddressPhone = Address::query()
            ->where('user_id', $user->id)
            ->latest()
            ->value('phone');

        return [
            'name' => $user->name ?: $user->display_name,
            'email' => $user->email,
            'phone' => $user->mobile ?: $selectedAddress?->phone ?: $latestAddressPhone ?: '',
        ];
    }

    private function saveCustomerProfile(array $validated): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        $name = trim((string) $validated['customer_name']);
        $phone = trim((string) $validated['customer_phone']);
        $nameParts = preg_split('/\s+/', $name, 2) ?: [$name];

        $user->forceFill([
            'name' => $name,
            'first_name' => $nameParts[0] ?? $name,
            'last_name' => $nameParts[1] ?? null,
            'mobile' => $phone,
        ])->save();
    }

    private function saveCustomerAddress(array $validated): ?Address
    {
        if (! auth()->check()) {
            return null;
        }

        $userId = (int) auth()->id();
        $mode = $validated['address_mode'] ?? 'selected';
        $selectedAddressId = (int) ($validated['selected_address_id'] ?? 0);
        $setAsDefault = (bool) ($validated['set_as_default'] ?? false);

        $payload = [
            'user_id' => $userId,
            'full_name' => $validated['customer_name'],
            'phone' => $validated['customer_phone'],
            'address_line_1' => $validated['address_line_1'],
            'address_line_2' => $validated['address_line_2'] ?? null,
            'city' => $validated['city'],
            'state' => $validated['state'],
            'country' => $validated['country'],
            'postal_code' => $validated['postal_code'],
        ];

        $address = null;

        if ($selectedAddressId > 0 && in_array($mode, ['selected', 'update'], true)) {
            $address = Address::query()
                ->where('user_id', $userId)
                ->whereKey($selectedAddressId)
                ->first();
        }

        if ($mode === 'update' && ! $address) {
            throw ValidationException::withMessages([
                'selected_address_id' => 'Please choose a saved address to update.',
            ]);
        }

        if ($mode === 'update' && $address) {
            $address->update($payload);
        } elseif ($mode === 'new' || ! $address) {
            $address = Address::create($payload + [
                'is_default' => false,
            ]);
            $setAsDefault = $setAsDefault || ! Address::query()
                ->where('user_id', $userId)
                ->where('id', '!=', $address->id)
                ->exists();
        }

        if ($address && ($setAsDefault || ! Address::query()->where('user_id', $userId)->where('is_default', true)->exists())) {
            Address::query()
                ->where('user_id', $userId)
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);

            $address->forceFill(['is_default' => true])->save();
        }

        return $address;
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'ARN-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}

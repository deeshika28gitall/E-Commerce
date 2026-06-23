<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(CartService $cart): View|RedirectResponse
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

        return view('checkout.show', [
            'items' => $items,
            'subtotal' => $cart->subtotal(),
            'discountAmount' => 0,
            'shippingAmount' => 0,
            'total' => $cart->subtotal(),
            'savedAddresses' => $savedAddresses,
            'selectedAddress' => $selectedAddress,
            'customerInfo' => $customerInfo,
        ]);
    }

    public function placeOrder(Request $request, CartService $cart, OrderNotificationService $notifications): RedirectResponse
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('cart_warning', 'Your cart is empty. Add a product before checkout.');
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
        ]);

        if (auth()->check()) {
            $validated['customer_email'] = auth()->user()->email;
        }

        try {
            $order = DB::transaction(function () use ($validated, $items, $cart): Order {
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

                    if ((int) $variant->stock_quantity < (int) $item['quantity']) {
                        throw ValidationException::withMessages([
                            'cart' => 'Only ' . (int) $variant->stock_quantity . ' item(s) are available for ' . $item['name'] . '.',
                        ]);
                    }
                }

                $subtotal = round($items->sum('line_total'), 2);
                $discountAmount = 0.0;
                $shippingAmount = 0.0;
                $totalAmount = round($subtotal - $discountAmount + $shippingAmount, 2);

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
                    'shipping_amount' => $shippingAmount,
                    'total_amount' => $totalAmount,
                    'payment_status' => 'cod_pending',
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

                    $variant->decrement('stock_quantity', $quantity);
                    $variant->product?->refresh()->syncVariantStock();
                }

                $cart->clear();

                return $order->load(['address', 'items']);
            });
        } catch (ValidationException $exception) {
            throw $exception;
        }

        session()->put('order_success_id', $order->id);
        $notifications->send($order, 'placed');

        return redirect()
            ->route('checkout.success', $order)
            ->with('cart_success', 'Your order has been placed successfully.');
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

        $order->load(['address', 'items']);

        return view('checkout.success', [
            'order' => $order,
        ]);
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

<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\InventoryService;
use App\Services\InvoicePdfService;
use App\Services\OrderCancellationService;
use App\Services\ReturnEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function dashboard(): View
    {
        $user = auth()->user();
        $orders = $user->orders();

        return view('account.dashboard', [
            'stats' => [
                'total_orders' => (clone $orders)->count(),
                'pending_orders' => (clone $orders)->where('order_status', Order::STATUS_PENDING)->count(),
                'delivered_orders' => (clone $orders)->whereIn('order_status', [
                    Order::STATUS_DELIVERED,
                    Order::STATUS_COMPLETED,
                ])->count(),
                'wishlist_items' => $user->wishlistItems()->count(),
                'saved_addresses' => $user->addresses()->count(),
            ],
            'recentOrders' => $user->orders()
                ->withCount('items')
                ->latest()
                ->limit(4)
                ->get(),
        ]);
    }

    public function profile(): View
    {
        return view('account.profile');
    }

    public function orders(ReturnEligibilityService $returnEligibility): View
    {
        $orders = auth()->user()
            ->orders()
            ->with(['items.returnItems.returnRequest'])
            ->withCount('items')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('account.orders', [
            'orders' => $orders,
            'returnEligibility' => $orders->getCollection()
                ->mapWithKeys(fn (Order $order) => [$order->id => [
                    'eligible' => $returnEligibility->orderEligible($order) && $returnEligibility->eligibleItems($order)->isNotEmpty(),
                    'message' => $this->returnEligibilityMessage($order, $returnEligibility),
                ]])
                ->all(),
        ]);
    }

    public function trackOrder(Request $request): View
    {
        return view('account.track-order', [
            'orders' => auth()->user()
                ->orders()
                ->with(['address', 'items', 'shippingHistories'])
                ->latest()
                ->paginate(8)
                ->withQueryString(),
        ]);
    }

    public function addresses(): View
    {
        $addresses = auth()->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        return view('account.addresses', [
            'addresses' => $addresses,
            'defaultAddress' => $addresses->firstWhere('is_default', true) ?: $addresses->first(),
        ]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $this->validateAddress($request);
        $user = auth()->user();
        $setDefault = (bool) ($validated['is_default'] ?? false) || ! $user->addresses()->exists();

        $address = $user->addresses()->create($validated + [
            'is_default' => false,
        ]);

        if ($setDefault) {
            $this->makeDefaultAddress($address);
        }

        return redirect()
            ->route('account.addresses')
            ->with('cart_success', 'Delivery address saved.');
    }

    public function updateAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless((int) $address->user_id === auth()->id(), 403);

        $validated = $this->validateAddress($request);
        $setDefault = (bool) ($validated['is_default'] ?? false);

        $address->update($validated + [
            'is_default' => $address->is_default,
        ]);

        if ($setDefault || $address->is_default) {
            $this->makeDefaultAddress($address);
        }

        return redirect()
            ->route('account.addresses')
            ->with('cart_success', 'Delivery address updated.');
    }

    public function showOrder(Order $order, ReturnEligibilityService $returnEligibility): View
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        $order->load(['address', 'items.product', 'items.variant', 'items.returnItems.returnRequest', 'shippingHistories', 'latestCancellation']);
        $eligibleItems = $returnEligibility->eligibleItems($order);

        return view('account.order-show', [
            'order' => $order,
            'canRequestReturn' => $returnEligibility->orderEligible($order) && $eligibleItems->isNotEmpty(),
            'returnUnavailableMessage' => $this->returnEligibilityMessage($order, $returnEligibility),
        ]);
    }

    public function downloadInvoice(Order $order, InvoicePdfService $invoice): Response
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        return response($invoice->make($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-' . $order->order_number . '.pdf"',
        ]);
    }

    public function reorder(Order $order, CartService $cart, InventoryService $inventory): RedirectResponse
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        $order->load(['items.variant.product']);
        $added = 0;
        $skipped = 0;

        foreach ($order->items as $item) {
            $variant = $item->variant;

            if (! $variant || ! $variant->product || ! $variant->isPurchasable()) {
                $skipped++;
                continue;
            }

            $availableStock = $inventory->availableStock($variant);
            $cart->add($variant, $availableStock === PHP_INT_MAX ? (int) $item->quantity : min((int) $item->quantity, $availableStock));
            $added++;
        }

        if ($added === 0) {
            return back()->with('cart_warning', 'None of the products from this order are currently available to reorder.');
        }

        $message = $added . ' item(s) added back to cart.';

        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' unavailable item(s) were skipped.';
        }

        return redirect()
            ->route('cart.index')
            ->with('cart_success', $message);
    }

    public function cancelOrder(Request $request, Order $order, OrderCancellationService $cancellations): RedirectResponse
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:191'],
            'other_reason' => ['required_if:reason,Other', 'nullable', 'string', 'max:1000'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'confirm_cancellation' => ['accepted'],
        ]);

        $cancellation = $cancellations->request($order, $validated, (int) auth()->id());

        return back()->with(
            $cancellation->status === \App\Models\OrderCancellation::STATUS_COMPLETED ? 'cart_success' : 'cart_warning',
            $cancellation->status === \App\Models\OrderCancellation::STATUS_COMPLETED
                ? 'Your order has been cancelled.'
                : 'Your cancellation request has been sent for admin approval.'
        );
    }

    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:191'],
            'phone' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s()]{7,15}$/'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:20'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }

    private function makeDefaultAddress(Address $address): void
    {
        Address::query()
            ->where('user_id', auth()->id())
            ->where('id', '!=', $address->id)
            ->update(['is_default' => false]);

        $address->forceFill(['is_default' => true])->save();
    }

    private function returnEligibilityMessage(Order $order, ReturnEligibilityService $returnEligibility): string
    {
        if (! $order->isDelivered()) {
            return 'Available after delivery';
        }

        if (! $returnEligibility->orderEligible($order)) {
            return 'Return window closed';
        }

        if ($returnEligibility->eligibleItems($order)->isEmpty()) {
            return 'No eligible items left';
        }

        return 'Eligible';
    }
}

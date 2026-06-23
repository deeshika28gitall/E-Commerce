<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\InvoicePdfService;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(): View
    {
        return view('account.profile');
    }

    public function orders(): View
    {
        return view('account.orders', [
            'orders' => auth()->user()
                ->orders()
                ->latest()
                ->paginate(10)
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

    public function showOrder(Order $order): View
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        $order->load(['address', 'items.product', 'items.variant']);

        return view('account.order-show', [
            'order' => $order,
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

    public function reorder(Order $order, CartService $cart): RedirectResponse
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        $order->load(['items.variant.product']);
        $added = 0;
        $skipped = 0;

        foreach ($order->items as $item) {
            $variant = $item->variant;

            if (! $variant || ! $variant->product || ! $variant->is_active || $variant->product->status !== 'active' || (int) $variant->stock_quantity < 1) {
                $skipped++;
                continue;
            }

            $cart->add($variant, min((int) $item->quantity, (int) $variant->stock_quantity));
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

    public function cancelOrder(Order $order, OrderNotificationService $notifications): RedirectResponse
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        if (! $order->canBeCancelled()) {
            return back()->with('cart_warning', 'This order can no longer be cancelled.');
        }

        $order->forceFill([
            'order_status' => Order::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ])->save();

        $notifications->send($order->fresh(['address', 'items']), 'cancelled');

        return back()->with('cart_success', 'Your order has been cancelled.');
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
}

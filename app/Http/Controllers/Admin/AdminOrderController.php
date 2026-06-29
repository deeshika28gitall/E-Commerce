<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGatewaySetting;
use App\Notifications\OrderShippingStatusNotification;
use App\Services\OrderNotificationService;
use App\Services\OrderShippingService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $this->normalizeStatus($request->string('status')->toString());

        $orders = Order::query()
            ->withCount('items')
            ->when($status !== 'all', fn ($query) => $query->where('order_status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['address', 'items.product', 'items.variant', 'user', 'couponOffer', 'latestCancellation.handler', 'shippingHistories.creator', 'payments' => fn ($query) => $query->latest()]);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    public function update(Request $request, Order $order, OrderNotificationService $notifications, OrderShippingService $shipping, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'string', Rule::in(array_keys(Order::statuses()))],
            'payment_status' => ['required', 'string', 'max:40'],
            'courier_name' => ['nullable', 'string', 'max:191'],
            'tracking_number' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9\-_\/ ]*$/'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
            'shipment_id' => ['nullable', 'string', 'max:191'],
            'shipping_status' => ['required', 'string', Rule::in(array_keys(Order::shippingStatuses()))],
            'shipping_notes' => ['nullable', 'string', 'max:2000'],
            'estimated_delivery_date' => ['nullable', 'date'],
            'actual_delivery_date' => ['nullable', 'date', 'after_or_equal:estimated_delivery_date'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'admin_payment_override' => ['nullable', 'boolean'],
        ]);

        if (
            $order->payment_provider !== PaymentGatewaySetting::PROVIDER_COD
            && $validated['payment_status'] === Payment::STATUS_PAID
            && ! $order->payments()->where('status', Payment::STATUS_PAID)->exists()
            && ! $request->boolean('admin_payment_override')
        ) {
            return back()->withInput()->with('admin_error', 'Online payments can be marked paid only after gateway confirmation, unless you confirm an admin override.');
        }

        $previousStatus = $order->order_status;

        if ($validated['order_status'] === Order::STATUS_CANCELLED && $previousStatus !== Order::STATUS_CANCELLED && ! $order->latestCancellation()->where('status', \App\Models\OrderCancellation::STATUS_COMPLETED)->exists()) {
            return back()->withInput()->with('admin_error', 'Use Cancellation Requests to cancel orders so the reason, approval, inventory release, and courier placeholder are recorded.');
        }

        $previousShippingStatus = $order->shipping_status ?: Order::SHIPPING_PENDING;
        $syncedOrderStatus = $shipping->syncOrderStatus($order, $validated['shipping_status']);

        if ($syncedOrderStatus) {
            $validated['order_status'] = $syncedOrderStatus;
        }

        $timestamps = [];

        if (in_array($validated['shipping_status'], [Order::SHIPPING_SHIPPED, Order::SHIPPING_IN_TRANSIT], true) && ! $order->shipped_at) {
            $timestamps['shipped_at'] = now();
        }

        if ($validated['shipping_status'] === Order::SHIPPING_DELIVERED && ! $order->delivered_at) {
            $timestamps['delivered_at'] = now();
        }

        if ($validated['shipping_status'] === Order::SHIPPING_CANCELLED && ! $order->cancelled_at) {
            $timestamps['cancelled_at'] = now();
        }

        unset($validated['admin_payment_override']);

        $paymentTimestamps = [];

        if ($order->payment_provider === PaymentGatewaySetting::PROVIDER_COD && $validated['payment_status'] === Payment::STATUS_PAID && ! $order->paid_at) {
            $paymentTimestamps['paid_at'] = now();
        }

        if ($validated['payment_status'] !== Payment::STATUS_PAID) {
            $paymentTimestamps['paid_at'] = null;
        }

        $order->update($validated + $timestamps + $paymentTimestamps);

        if ($previousShippingStatus !== $order->shipping_status) {
            $shipping->recordStatusChange($order, $order->shipping_status, $order->shipping_notes, auth()->id());

            if (in_array($order->shipping_status, [
                Order::SHIPPING_PACKED,
                Order::SHIPPING_SHIPPED,
                Order::SHIPPING_OUT_FOR_DELIVERY,
                Order::SHIPPING_DELIVERED,
            ], true) && $order->customer_email) {
                try {
                    Notification::route('mail', $order->customer_email)
                        ->notify(new OrderShippingStatusNotification($order->fresh(['address', 'items']), $order->shipping_status));
                } catch (\Throwable $exception) {
                    Log::warning('Shipment status email failed.', [
                        'order_id' => $order->id,
                        'shipping_status' => $order->shipping_status,
                        'exception' => $exception::class,
                    ]);
                }
            }
        }

        if ($previousStatus !== $order->order_status) {
            if ($order->order_status === Order::STATUS_SHIPPED) {
                $notifications->send($order->fresh(['address', 'items']), 'shipped');
            }

            if (in_array($order->order_status, [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED], true)) {
                $notifications->send($order->fresh(['address', 'items']), 'delivered');
            }

            if ($order->order_status === Order::STATUS_CANCELLED) {
                $notifications->send($order->fresh(['address', 'items']), 'cancelled');
            }
        }

        return back()->with('admin_success', 'Order tracking details updated.');
    }

    private function normalizeStatus(string $status): string
    {
        return in_array($status, ['all', ...array_keys(Order::statuses())], true)
            ? $status
            : 'all';
    }
}

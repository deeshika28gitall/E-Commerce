<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $order->load(['address', 'items.product', 'items.variant', 'user']);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    public function update(Request $request, Order $order, OrderNotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'string', Rule::in(array_keys(Order::statuses()))],
            'payment_status' => ['required', 'string', 'max:40'],
            'courier_name' => ['nullable', 'string', 'max:191'],
            'tracking_number' => ['nullable', 'string', 'max:191'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousStatus = $order->order_status;
        $timestamps = [];

        if ($validated['order_status'] === Order::STATUS_SHIPPED && ! $order->shipped_at) {
            $timestamps['shipped_at'] = now();
        }

        if (in_array($validated['order_status'], [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED], true) && ! $order->delivered_at) {
            $timestamps['delivered_at'] = now();
        }

        if ($validated['order_status'] === Order::STATUS_CANCELLED && ! $order->cancelled_at) {
            $timestamps['cancelled_at'] = now();
        }

        $order->update($validated + $timestamps);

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

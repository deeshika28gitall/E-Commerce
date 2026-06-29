<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderCancellation;
use App\Services\OrderCancellationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrderCancellationController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $cancellations = OrderCancellation::query()
            ->with(['order', 'customer', 'handler'])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('cancellation_number', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('order', fn (Builder $orderQuery) => $orderQuery->where('order_number', 'like', "%{$search}%"))
                        ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->latest('requested_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.cancellations.index', [
            'cancellations' => $cancellations,
            'statuses' => OrderCancellation::statuses(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function show(OrderCancellation $orderCancellation): View
    {
        return view('admin.cancellations.show', [
            'cancellation' => $orderCancellation->load(['order.items', 'order.address', 'customer', 'handler']),
        ]);
    }

    public function approve(Request $request, OrderCancellation $orderCancellation, OrderCancellationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->approve($orderCancellation, (int) auth()->id(), $validated['admin_note'] ?? null);

        return back()->with('admin_success', 'Cancellation approved and order cancelled.');
    }

    public function reject(Request $request, OrderCancellation $orderCancellation, OrderCancellationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in([OrderCancellation::STATUS_REJECTED])],
        ]);

        $service->reject($orderCancellation, (int) auth()->id(), $validated['admin_note']);

        return back()->with('admin_success', 'Cancellation request rejected.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Services\ReturnExchangeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminReturnController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $type = (string) $request->query('type', 'all');
        $search = trim((string) $request->query('search', ''));

        $returns = ReturnRequest::query()
            ->with(['order', 'customer'])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($type !== 'all', fn (Builder $query) => $query->where('request_type', $type))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('return_number', 'like', "%{$search}%")
                        ->orWhereHas('order', fn (Builder $orderQuery) => $orderQuery->where('order_number', 'like', "%{$search}%"))
                        ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.returns.index', [
            'returns' => $returns,
            'statuses' => ReturnRequest::statuses(),
            'status' => $status,
            'type' => $type,
            'search' => $search,
        ]);
    }

    public function show(ReturnRequest $returnRequest): View
    {
        return view('admin.returns.show', [
            'returnRequest' => $returnRequest->load([
                'order.address',
                'customer',
                'items.product',
                'items.variant',
                'items.exchangeVariant',
                'histories.changedBy',
            ]),
            'statuses' => ReturnRequest::statuses(),
        ]);
    }

    public function updateStatus(Request $request, ReturnRequest $returnRequest, ReturnExchangeService $returns): RedirectResponse
    {
        $validated = $request->validate($this->statusRules());

        $returns->changeStatus($returnRequest, $validated['status'], $validated, 'admin', auth()->id());

        return back()->with('admin_success', 'Return request status updated.');
    }

    public function approve(Request $request, ReturnRequest $returnRequest, ReturnExchangeService $returns): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'pickup_date' => ['nullable', 'date'],
        ]);

        $returns->changeStatus($returnRequest, ReturnRequest::STATUS_APPROVED, $validated, 'admin', auth()->id());

        return back()->with('admin_success', 'Return request approved.');
    }

    public function reject(Request $request, ReturnRequest $returnRequest, ReturnExchangeService $returns): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $returns->changeStatus($returnRequest, ReturnRequest::STATUS_REJECTED, $validated, 'admin', auth()->id());

        return back()->with('admin_success', 'Return request rejected.');
    }

    private function statusRules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(ReturnRequest::statuses()))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'refund_method' => ['nullable', Rule::in(['original_payment', 'manual', 'store_credit'])],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'pickup_date' => ['nullable', 'date'],
            'courier_name' => ['nullable', 'string', 'max:191'],
            'tracking_number' => ['nullable', 'string', 'max:191'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
            'return_shipment_id' => ['nullable', 'string', 'max:191'],
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

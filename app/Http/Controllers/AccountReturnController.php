<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Services\ReturnEligibilityService;
use App\Services\ReturnExchangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountReturnController extends Controller
{
    public function index(): View
    {
        return view('account.returns.index', [
            'returns' => ReturnRequest::query()
                ->with('order')
                ->where('user_id', auth()->id())
                ->latest()
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function create(Order $order, ReturnEligibilityService $eligibility): View
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);
        $order->load(['items.product.variants', 'items.variant']);

        abort_unless($eligibility->orderEligible($order), 403);

        return view('account.returns.create', [
            'order' => $order,
            'eligibleItems' => $eligibility->eligibleItems($order),
            'reasons' => $this->reasons(),
        ]);
    }

    public function store(Request $request, Order $order, ReturnExchangeService $returns): RedirectResponse
    {
        abort_unless((int) $order->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'request_type' => ['required', Rule::in([ReturnRequest::TYPE_RETURN, ReturnRequest::TYPE_EXCHANGE])],
            'reason' => ['required', 'string', 'max:191'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array'],
            'items.*.selected' => ['nullable', 'boolean'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.reason' => ['nullable', 'string', 'max:191'],
            'items.*.condition_note' => ['nullable', 'string', 'max:1000'],
            'items.*.exchange_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $returnRequest = $returns->create($order->load('items'), $validated, $request->file('items', []));

        return redirect()
            ->route('account.returns.show', $returnRequest)
            ->with('cart_success', 'Return request submitted.');
    }

    public function show(ReturnRequest $returnRequest): View
    {
        abort_unless((int) $returnRequest->user_id === auth()->id(), 403);

        return view('account.returns.show', [
            'returnRequest' => $returnRequest->load(['order', 'items.product', 'items.variant', 'items.exchangeVariant', 'histories.changedBy']),
        ]);
    }

    public function cancel(ReturnRequest $returnRequest, ReturnExchangeService $returns): RedirectResponse
    {
        $returns->cancelByCustomer($returnRequest, (int) auth()->id());

        return back()->with('cart_success', 'Return request cancelled.');
    }

    private function reasons(): array
    {
        return [
            'Size or fit issue',
            'Wrong item received',
            'Damaged or defective',
            'Quality not as expected',
            'Changed my mind',
            'Other',
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CouponOffer;
use App\Models\Product;
use App\Support\CouponOfferImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCouponOfferController extends Controller
{
    public function index(): View
    {
        $search = trim((string) request('search', ''));
        $status = trim((string) request('status', ''));

        $offers = CouponOffer::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($builder) use ($search): void {
                    $builder->where('title', 'like', '%' . $search . '%')
                        ->orWhere('coupon_code', 'like', '%' . $search . '%');
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderedForDisplay()
            ->paginate(10)
            ->withQueryString();

        return view('admin.coupon-offers.index', compact('offers', 'search', 'status'));
    }

    public function create(): View
    {
        return view('admin.coupon-offers.create', [
            'offer' => new CouponOffer([
                'is_active' => true,
                'show_on_homepage' => false,
                'discount_type' => CouponOffer::DISCOUNT_PERCENTAGE,
                'discount_value' => 0,
            ]),
        ] + $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['coupon_code' => strtoupper(trim((string) $request->input('coupon_code', '')))]);

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:191'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['required', 'string', 'max:100', Rule::unique('coupon_offers', 'coupon_code')],
            'discount_text' => ['required', 'string', 'max:191'],
            'discount_type' => ['required', 'string', 'in:' . implode(',', array_keys(CouponOffer::discountTypes()))],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'minimum_order_amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'maximum_discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'button_text' => ['required', 'string', 'max:120'],
            'button_link' => ['required', 'string', 'max:2048'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'image_current' => ['nullable', 'string', 'max:2048'],
            'image_remove' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'show_on_homepage' => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'total_usage_limit' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'per_user_usage_limit' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'first_order_only' => ['nullable', 'boolean'],
            'free_shipping_coupon' => ['nullable', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $startDate = trim((string) $request->input('start_date', ''));
            $endDate = trim((string) $request->input('end_date', ''));
            $discountType = (string) $request->input('discount_type', '');
            $discountValue = (float) $request->input('discount_value', 0);

            $keepsCurrentImage = trim((string) $request->input('image_current', '')) !== ''
                && ! $request->boolean('image_remove');

            if ($discountType !== CouponOffer::DISCOUNT_FREE_SHIPPING && $discountValue <= 0) {
                $validator->errors()->add('discount_value', 'Enter a discount value greater than zero.');
            }

            if ($request->boolean('show_on_homepage') && ! $keepsCurrentImage && ! $request->hasFile('image_file')) {
                $validator->errors()->add('image_file', 'Please upload a banner image when showing this coupon on the homepage slider.');
            }

            if ($startDate !== '' && $endDate !== '' && Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
                $validator->errors()->add('end_date', 'The end date must be the same as or after the start date.');
            }
        });

        $validated = $validator->validate();

        DB::transaction(function () use ($request, $validated): void {
            $offer = new CouponOffer();
            $offer->fill([
                'title' => $validated['title'],
                'subtitle' => $validated['subtitle'] ?? null,
                'coupon_code' => $validated['coupon_code'],
                'discount_text' => $validated['discount_text'],
                'discount_type' => $validated['discount_type'],
                'discount_value' => $validated['discount_type'] === CouponOffer::DISCOUNT_FREE_SHIPPING ? 0 : ($validated['discount_value'] ?? 0),
                'minimum_order_amount' => $validated['minimum_order_amount'] ?? null,
                'maximum_discount_amount' => $this->positiveAmountOrNull($validated['maximum_discount_amount'] ?? null),
                'button_text' => $validated['button_text'],
                'button_link' => $validated['button_link'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'show_on_homepage' => $request->boolean('show_on_homepage'),
                'display_order' => $validated['display_order'] ?? null,
                'total_usage_limit' => $validated['total_usage_limit'] ?? null,
                'per_user_usage_limit' => $validated['per_user_usage_limit'] ?? null,
                'first_order_only' => $request->boolean('first_order_only'),
                'free_shipping_coupon' => $request->boolean('free_shipping_coupon') || $validated['discount_type'] === CouponOffer::DISCOUNT_FREE_SHIPPING,
                'product_ids' => collect($validated['product_ids'] ?? [])->map(fn ($id) => (int) $id)->values()->all(),
                'category_ids' => collect($validated['category_ids'] ?? [])->map(fn ($id) => (int) $id)->values()->all(),
            ]);
            $offer->image_path = $this->resolveImagePath($request, null);
            $offer->save();
        });

        return redirect()
            ->route('admin.coupon-offers.index')
            ->with('admin_success', 'Coupon offer created successfully.');
    }

    public function show(CouponOffer $couponOffer): View
    {
        return view('admin.coupon-offers.show', [
            'offer' => $couponOffer,
            'orders' => \App\Models\Order::query()
                ->where(function ($query) use ($couponOffer): void {
                    $query->where('coupon_offer_id', $couponOffer->id)
                        ->orWhereRaw('UPPER(coupon_code) = ?', [$couponOffer->normalizedCode()]);
                })
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function edit(CouponOffer $couponOffer): View
    {
        return view('admin.coupon-offers.edit', [
            'offer' => $couponOffer,
        ] + $this->formOptions());
    }

    public function update(Request $request, CouponOffer $couponOffer): RedirectResponse
    {
        $request->merge(['coupon_code' => strtoupper(trim((string) $request->input('coupon_code', '')))]);

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:191'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['required', 'string', 'max:100', Rule::unique('coupon_offers', 'coupon_code')->ignore($couponOffer)],
            'discount_text' => ['required', 'string', 'max:191'],
            'discount_type' => ['required', 'string', 'in:' . implode(',', array_keys(CouponOffer::discountTypes()))],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'minimum_order_amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'maximum_discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'button_text' => ['required', 'string', 'max:120'],
            'button_link' => ['required', 'string', 'max:2048'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'image_current' => ['nullable', 'string', 'max:2048'],
            'image_remove' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'show_on_homepage' => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'total_usage_limit' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'per_user_usage_limit' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'first_order_only' => ['nullable', 'boolean'],
            'free_shipping_coupon' => ['nullable', 'boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $startDate = trim((string) $request->input('start_date', ''));
            $endDate = trim((string) $request->input('end_date', ''));
            $discountType = (string) $request->input('discount_type', '');
            $discountValue = (float) $request->input('discount_value', 0);

            $keepsCurrentImage = trim((string) $request->input('image_current', '')) !== ''
                && ! $request->boolean('image_remove');

            if ($discountType !== CouponOffer::DISCOUNT_FREE_SHIPPING && $discountValue <= 0) {
                $validator->errors()->add('discount_value', 'Enter a discount value greater than zero.');
            }

            if ($request->boolean('show_on_homepage') && ! $keepsCurrentImage && ! $request->hasFile('image_file')) {
                $validator->errors()->add('image_file', 'Please upload a banner image when showing this coupon on the homepage slider.');
            }

            if ($startDate !== '' && $endDate !== '' && Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
                $validator->errors()->add('end_date', 'The end date must be the same as or after the start date.');
            }
        });

        $validated = $validator->validate();
        DB::transaction(function () use ($request, $validated, $couponOffer): void {
            $couponOffer->fill([
                'title' => $validated['title'],
                'subtitle' => $validated['subtitle'] ?? null,
                'coupon_code' => $validated['coupon_code'],
                'discount_text' => $validated['discount_text'],
                'discount_type' => $validated['discount_type'],
                'discount_value' => $validated['discount_type'] === CouponOffer::DISCOUNT_FREE_SHIPPING ? 0 : ($validated['discount_value'] ?? 0),
                'minimum_order_amount' => $validated['minimum_order_amount'] ?? null,
                'maximum_discount_amount' => $this->positiveAmountOrNull($validated['maximum_discount_amount'] ?? null),
                'button_text' => $validated['button_text'],
                'button_link' => $validated['button_link'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $request->boolean('is_active', false),
                'show_on_homepage' => $request->boolean('show_on_homepage'),
                'display_order' => $validated['display_order'] ?? null,
                'total_usage_limit' => $validated['total_usage_limit'] ?? null,
                'per_user_usage_limit' => $validated['per_user_usage_limit'] ?? null,
                'first_order_only' => $request->boolean('first_order_only'),
                'free_shipping_coupon' => $request->boolean('free_shipping_coupon') || $validated['discount_type'] === CouponOffer::DISCOUNT_FREE_SHIPPING,
                'product_ids' => collect($validated['product_ids'] ?? [])->map(fn ($id) => (int) $id)->values()->all(),
                'category_ids' => collect($validated['category_ids'] ?? [])->map(fn ($id) => (int) $id)->values()->all(),
            ]);
            $couponOffer->image_path = $this->resolveImagePath($request, $couponOffer->image_path);
            $couponOffer->save();
        });

        return redirect()
            ->route('admin.coupon-offers.index')
            ->with('admin_success', 'Coupon offer updated successfully.');
    }

    public function destroy(CouponOffer $couponOffer): RedirectResponse
    {
        $couponOffer->delete();

        return redirect()
            ->route('admin.coupon-offers.index')
            ->with('admin_success', 'Coupon offer deleted successfully.');
    }

    private function resolveImagePath(Request $request, ?string $currentValue): string
    {
        $currentValue = trim((string) ($currentValue ?? ''));

        if ($request->boolean('image_remove')) {
            return '';
        }

        if ($request->hasFile('image_file')) {
            return CouponOfferImageStorage::store($request->file('image_file'));
        }

        return $currentValue;
    }

    private function positiveAmountOrNull(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $amount = (float) $value;

        return $amount > 0 ? $amount : null;
    }

    private function formOptions(): array
    {
        return [
            'discountTypes' => CouponOffer::discountTypes(),
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}

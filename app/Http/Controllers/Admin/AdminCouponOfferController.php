<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CouponOffer;
use App\Support\CouponOfferImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AdminCouponOfferController extends Controller
{
    public function index(): View
    {
        return view('admin.coupon-offers.index', [
            'offers' => CouponOffer::query()
                ->orderedForDisplay()
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.coupon-offers.create', [
            'offer' => new CouponOffer([
                'is_active' => true,
                'show_on_homepage' => false,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:191'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['required', 'string', 'max:100'],
            'discount_text' => ['required', 'string', 'max:191'],
            'button_text' => ['required', 'string', 'max:120'],
            'button_link' => ['required', 'string', 'max:2048'],
            'image_file' => ['required_without:image_current', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'image_current' => ['nullable', 'string', 'max:2048'],
            'image_remove' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'show_on_homepage' => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $startDate = trim((string) $request->input('start_date', ''));
            $endDate = trim((string) $request->input('end_date', ''));

            if ($request->boolean('image_remove') && ! $request->hasFile('image_file')) {
                $validator->errors()->add('image_file', 'Please upload an image for the offer banner.');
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
                'button_text' => $validated['button_text'],
                'button_link' => $validated['button_link'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'show_on_homepage' => $request->boolean('show_on_homepage'),
                'display_order' => $validated['display_order'] ?? null,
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
        ]);
    }

    public function edit(CouponOffer $couponOffer): View
    {
        return view('admin.coupon-offers.edit', [
            'offer' => $couponOffer,
        ]);
    }

    public function update(Request $request, CouponOffer $couponOffer): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:191'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['required', 'string', 'max:100'],
            'discount_text' => ['required', 'string', 'max:191'],
            'button_text' => ['required', 'string', 'max:120'],
            'button_link' => ['required', 'string', 'max:2048'],
            'image_file' => ['required_without:image_current', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'image_current' => ['nullable', 'string', 'max:2048'],
            'image_remove' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'show_on_homepage' => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $startDate = trim((string) $request->input('start_date', ''));
            $endDate = trim((string) $request->input('end_date', ''));

            if ($request->boolean('image_remove') && ! $request->hasFile('image_file')) {
                $validator->errors()->add('image_file', 'Please upload an image for the offer banner.');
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
                'button_text' => $validated['button_text'],
                'button_link' => $validated['button_link'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $request->boolean('is_active', false),
                'show_on_homepage' => $request->boolean('show_on_homepage'),
                'display_order' => $validated['display_order'] ?? null,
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
}

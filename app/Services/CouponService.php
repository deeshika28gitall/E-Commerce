<?php

namespace App\Services;

use App\Models\CouponOffer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CouponService
{
    public const SESSION_APPLIED_CODE = 'checkout.coupon_code';
    public const SESSION_SUGGESTED_CODE = 'checkout.suggested_coupon_code';

    public function rememberSuggested(string $code): void
    {
        $code = $this->normalizeCode($code);

        if ($code !== '') {
            session()->put(self::SESSION_SUGGESTED_CODE, $code);
        }
    }

    public function appliedCode(): ?string
    {
        $code = $this->normalizeCode((string) session(self::SESSION_APPLIED_CODE, ''));

        return $code !== '' ? $code : null;
    }

    public function suggestedCode(): ?string
    {
        $code = $this->normalizeCode((string) session(self::SESSION_SUGGESTED_CODE, ''));

        return $code !== '' ? $code : null;
    }

    public function apply(string $code): void
    {
        $code = $this->normalizeCode($code);
        session()->put(self::SESSION_APPLIED_CODE, $code);
        session()->put(self::SESSION_SUGGESTED_CODE, $code);
    }

    public function forget(): void
    {
        session()->forget(self::SESSION_APPLIED_CODE);
    }

    public function clearAll(): void
    {
        session()->forget([self::SESSION_APPLIED_CODE, self::SESSION_SUGGESTED_CODE]);
    }

    public function quote(Collection $items, ?User $user, ?string $code = null, float $shippingAmount = 0.0): array
    {
        $subtotal = round((float) $items->sum('line_total'), 2);
        $shippingAmount = max(0.0, round($shippingAmount, 2));
        $code = $this->normalizeCode($code ?? (string) session(self::SESSION_APPLIED_CODE, ''));
        $emptyQuote = [
            'coupon' => null,
            'code' => null,
            'discount_amount' => 0.0,
            'shipping_discount_amount' => 0.0,
            'shipping_amount' => $shippingAmount,
            'total' => round($subtotal + $shippingAmount, 2),
            'message' => null,
            'error' => null,
        ];

        if ($code === '') {
            return $emptyQuote;
        }

        $coupon = CouponOffer::query()
            ->whereRaw('UPPER(coupon_code) = ?', [$code])
            ->first();

        if (! $coupon) {
            return $emptyQuote + ['code' => $code, 'error' => 'Coupon code was not found.'];
        }

        $validationError = $this->validateCoupon($coupon, $items, $user, $subtotal);

        if ($validationError) {
            return $emptyQuote + ['coupon' => $coupon, 'code' => $code, 'error' => $validationError];
        }

        $eligibleSubtotal = $this->eligibleSubtotal($coupon, $items);
        $discountAmount = $this->discountAmount($coupon, $eligibleSubtotal, $subtotal);
        $shippingDiscount = $coupon->isFreeShippingCoupon() ? $shippingAmount : 0.0;
        $discountAmount = min($discountAmount, $subtotal);
        $total = max(0.0, round($subtotal - $discountAmount + max(0.0, $shippingAmount - $shippingDiscount), 2));

        return [
            'coupon' => $coupon,
            'code' => $coupon->normalizedCode(),
            'discount_amount' => round($discountAmount, 2),
            'shipping_discount_amount' => round($shippingDiscount, 2),
            'shipping_amount' => round(max(0.0, $shippingAmount - $shippingDiscount), 2),
            'total' => $total,
            'message' => 'Coupon ' . $coupon->normalizedCode() . ' applied.',
            'error' => null,
        ];
    }

    public function checkoutOptions(Collection $items, ?User $user): array
    {
        $subtotal = round((float) $items->sum('line_total'), 2);
        $today = now()->toDateString();

        $coupons = CouponOffer::query()
            ->where('is_active', true)
            ->where(function ($query) use ($today): void {
                $query->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($query) use ($today): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $today);
            })
            ->orderedForDisplay()
            ->get();

        $available = collect();
        $nearMisses = collect();

        foreach ($coupons as $coupon) {
            if ($this->eligibleSubtotal($coupon, $items) <= 0) {
                continue;
            }

            if ($coupon->total_usage_limit !== null && $coupon->used_count >= (int) $coupon->total_usage_limit) {
                continue;
            }

            if ($user && $coupon->per_user_usage_limit !== null && $coupon->usageCountForUser($user) >= (int) $coupon->per_user_usage_limit) {
                continue;
            }

            if ($user && $coupon->first_order_only && Order::query()->where('user_id', $user->id)->exists()) {
                continue;
            }

            $minimumOrderAmount = $coupon->minimum_order_amount !== null ? (float) $coupon->minimum_order_amount : null;

            if ($minimumOrderAmount !== null && $subtotal < $minimumOrderAmount) {
                $nearMisses->push([
                    'coupon' => $coupon,
                    'missing_amount' => round($minimumOrderAmount - $subtotal, 2),
                ]);

                continue;
            }

            $quote = $this->quote($items, $user, $coupon->normalizedCode());

            if (! $quote['error']) {
                $available->push([
                    'coupon' => $coupon,
                    'discount_amount' => (float) $quote['discount_amount'],
                    'shipping_discount_amount' => (float) $quote['shipping_discount_amount'],
                    'total' => (float) $quote['total'],
                ]);
            }
        }

        $available = $available
            ->sortByDesc(fn (array $option): float => (float) $option['discount_amount'] + (float) $option['shipping_discount_amount'])
            ->values();

        return [
            'best' => $available->first(),
            'available' => $available,
            'near_misses' => $nearMisses->values(),
        ];
    }

    public function validateCoupon(CouponOffer $coupon, Collection $items, ?User $user, float $subtotal): ?string
    {
        if (! $coupon->is_active) {
            return 'This coupon is inactive.';
        }

        if ($coupon->start_date && $coupon->start_date->isFuture()) {
            return 'This coupon is not active yet.';
        }

        if ($coupon->end_date && $coupon->end_date->isPast()) {
            return 'This coupon has expired.';
        }

        if ($subtotal <= 0) {
            return 'Your cart is empty.';
        }

        if ($coupon->minimum_order_amount !== null && $subtotal < (float) $coupon->minimum_order_amount) {
            return 'Minimum order amount for this coupon is ₹' . number_format((float) $coupon->minimum_order_amount, 0) . '.';
        }

        if ($coupon->total_usage_limit !== null && $coupon->used_count >= (int) $coupon->total_usage_limit) {
            return 'This coupon has reached its usage limit.';
        }

        if ($user && $coupon->per_user_usage_limit !== null && $coupon->usageCountForUser($user) >= (int) $coupon->per_user_usage_limit) {
            return 'You have already used this coupon.';
        }

        if ($user && $coupon->first_order_only && Order::query()->where('user_id', $user->id)->exists()) {
            return 'This coupon is only valid on your first order.';
        }

        if ($this->eligibleSubtotal($coupon, $items) <= 0) {
            return 'This coupon is not valid for the items in your cart.';
        }

        return null;
    }

    private function discountAmount(CouponOffer $coupon, float $eligibleSubtotal, float $subtotal): float
    {
        if ($coupon->isFreeShippingCoupon()) {
            return 0.0;
        }

        $discount = match ($coupon->discount_type) {
            CouponOffer::DISCOUNT_FIXED => (float) $coupon->discount_value,
            default => $eligibleSubtotal * ((float) $coupon->discount_value / 100),
        };

        $maximumDiscountAmount = $coupon->maximum_discount_amount !== null
            ? (float) $coupon->maximum_discount_amount
            : null;

        if ($maximumDiscountAmount !== null && $maximumDiscountAmount > 0) {
            $discount = min($discount, $maximumDiscountAmount);
        }

        return round(max(0.0, min($discount, $subtotal)), 2);
    }

    private function eligibleSubtotal(CouponOffer $coupon, Collection $items): float
    {
        $productIds = collect($coupon->product_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values();
        $categoryIds = collect($coupon->category_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values();

        if ($productIds->isEmpty() && $categoryIds->isEmpty()) {
            return round((float) $items->sum('line_total'), 2);
        }

        $itemProductIds = $items->pluck('product_id')->map(fn ($id) => (int) $id)->filter()->values();
        $productCategoryIds = Product::query()
            ->whereIn('id', $itemProductIds)
            ->with('categories:id')
            ->get()
            ->mapWithKeys(fn (Product $product) => [
                $product->id => $product->categories
                    ->pluck('id')
                    ->push($product->category_id)
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
            ]);

        return round((float) $items->filter(function (array $item) use ($productIds, $categoryIds, $productCategoryIds): bool {
            $productId = (int) ($item['product_id'] ?? 0);

            if ($productIds->contains($productId)) {
                return true;
            }

            $itemCategoryIds = collect($productCategoryIds->get($productId, []));

            return $categoryIds->isNotEmpty() && $itemCategoryIds->intersect($categoryIds)->isNotEmpty();
        })->sum('line_total'), 2);
    }

    private function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use App\Support\CouponOfferImageStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use App\Models\User;

class CouponOffer extends Model
{
    use Translatable;

    public const DISCOUNT_PERCENTAGE = 'percentage';
    public const DISCOUNT_FIXED = 'fixed';
    public const DISCOUNT_FREE_SHIPPING = 'free_shipping';

    protected $fillable = [
        'title',
        'subtitle',
        'coupon_code',
        'discount_text',
        'discount_type',
        'discount_value',
        'minimum_order_amount',
        'maximum_discount_amount',
        'button_text',
        'button_link',
        'image_path',
        'start_date',
        'end_date',
        'is_active',
        'show_on_homepage',
        'display_order',
        'total_usage_limit',
        'per_user_usage_limit',
        'first_order_only',
        'free_shipping_coupon',
        'product_ids',
        'category_ids',
    ];

    public function getTitleAttribute(mixed $value): mixed
    {
        return $this->translated('title') ?? $value;
    }

    public function getSubtitleAttribute(mixed $value): mixed
    {
        return $this->translated('subtitle') ?? $value;
    }

    public function getDiscountTextAttribute(mixed $value): mixed
    {
        return $this->translated('discount_text') ?? $value;
    }

    public function getButtonTextAttribute(mixed $value): mixed
    {
        return $this->translated('button_text') ?? $value;
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'discount_value' => 'decimal:2',
            'minimum_order_amount' => 'decimal:2',
            'maximum_discount_amount' => 'decimal:2',
            'is_active' => 'boolean',
            'show_on_homepage' => 'boolean',
            'display_order' => 'integer',
            'total_usage_limit' => 'integer',
            'per_user_usage_limit' => 'integer',
            'first_order_only' => 'boolean',
            'free_shipping_coupon' => 'boolean',
            'product_ids' => 'array',
            'category_ids' => 'array',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'coupon_offer_id');
    }

    public function normalizedCode(): string
    {
        return Str::upper(trim((string) $this->coupon_code));
    }

    public static function discountTypes(): array
    {
        return [
            self::DISCOUNT_PERCENTAGE => 'Percentage discount',
            self::DISCOUNT_FIXED => 'Fixed amount discount',
            self::DISCOUNT_FREE_SHIPPING => 'Free shipping',
        ];
    }

    public function isFreeShippingCoupon(): bool
    {
        return $this->free_shipping_coupon || $this->discount_type === self::DISCOUNT_FREE_SHIPPING;
    }

    public function getUsedCountAttribute(): int
    {
        return Order::query()
            ->where(function (Builder $query): void {
                $query->where('coupon_offer_id', $this->id)
                    ->orWhereRaw('UPPER(coupon_code) = ?', [$this->normalizedCode()]);
            })
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->count();
    }

    public function usageCountForUser(User $user): int
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where(function (Builder $query): void {
                $query->where('coupon_offer_id', $this->id)
                    ->orWhereRaw('UPPER(coupon_code) = ?', [$this->normalizedCode()]);
            })
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->count();
    }

    public function scopeHomepageSlider(Builder $query): Builder
    {
        $today = Carbon::today();

        return $query
            ->where('is_active', true)
            ->where('show_on_homepage', true)
            ->where(function (Builder $builder) use ($today): void {
                $builder->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', $today);
            })
            ->where(function (Builder $builder) use ($today): void {
                $builder->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $today);
            });
    }

    public function scopeOrderedForDisplay(Builder $query): Builder
    {
        return $query->orderByRaw('CASE WHEN display_order IS NULL THEN 1 ELSE 0 END, display_order ASC, id DESC');
    }

    public function getResolvedImageUrlAttribute(): ?string
    {
        return CouponOfferImageStorage::url($this->image_path);
    }

    protected static function booted(): void
    {
        static::saving(function (self $offer): void {
            $offer->coupon_code = $offer->normalizedCode();

            if ($offer->discount_type === self::DISCOUNT_FREE_SHIPPING) {
                $offer->free_shipping_coupon = true;
                $offer->discount_value = 0;
            }
        });

        static::updated(function (self $offer): void {
            if ($offer->wasChanged('image_path')) {
                CouponOfferImageStorage::delete($offer->getOriginal('image_path'));
            }
        });

        static::deleting(function (self $offer): void {
            CouponOfferImageStorage::delete($offer->image_path);
        });
    }
}

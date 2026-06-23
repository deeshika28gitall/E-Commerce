<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use App\Support\CouponOfferImageStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CouponOffer extends Model
{
    use Translatable;

    protected $fillable = [
        'title',
        'subtitle',
        'coupon_code',
        'discount_text',
        'button_text',
        'button_link',
        'image_path',
        'start_date',
        'end_date',
        'is_active',
        'show_on_homepage',
        'display_order',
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
            'is_active' => 'boolean',
            'show_on_homepage' => 'boolean',
            'display_order' => 'integer',
        ];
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

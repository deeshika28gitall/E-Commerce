<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'color_name',
        'color_code',
        'size_label',
        'stock_quantity',
        'price_adjustment',
        'sku',
        'main_image',
        'gallery_images',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'stock_quantity' => 'integer',
            'price_adjustment' => 'decimal:2',
            'gallery_images' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class, 'variant_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0);
    }

    public function getResolvedColorCodeAttribute(): ?string
    {
        $code = trim((string) $this->color_code);

        return $code !== '' ? $code : null;
    }

    public function getResolvedMainImageUrlAttribute(): ?string
    {
        return Product::resolveImageUrl($this->main_image);
    }

    public function getResolvedGalleryImageUrlsAttribute(): array
    {
        return collect($this->gallery_images ?? [])
            ->map(fn ($image) => Product::resolveImageUrl($image))
            ->filter()
            ->values()
            ->all();
    }

    public function getEffectivePriceAttribute(): float
    {
        $basePrice = $this->product?->has_sale ? (float) $this->product->sale_price : (float) $this->product?->price;
        $adjustment = (float) ($this->price_adjustment ?? 0);

        return round($basePrice + $adjustment, 2);
    }

    public function getEffectiveOriginalPriceAttribute(): float
    {
        $basePrice = (float) $this->product?->price;
        $adjustment = (float) ($this->price_adjustment ?? 0);

        return round($basePrice + $adjustment, 2);
    }
}

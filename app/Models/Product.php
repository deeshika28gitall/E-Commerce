<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Product extends Model
{
    use Translatable;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'short_description',
        'long_description',
        'collection_type',
        'collection_type_slug',
        'sku',
        'barcode',
        'price',
        'sale_price',
        'stock',
        'stock_quantity',
        'low_stock_threshold',
        'track_inventory',
        'allow_backorder',
        'is_out_of_stock',
        'main_image',
        'gallery_images',
        'status',
        'show_trending',
        'show_new_arrival',
        'show_best_seller',
        'show_offer',
        'show_festive',
        'homepage_sort_order',
        'badge_text',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'track_inventory' => 'boolean',
            'allow_backorder' => 'boolean',
            'is_out_of_stock' => 'boolean',
            'gallery_images' => 'array',
            'show_trending' => 'boolean',
            'show_new_arrival' => 'boolean',
            'show_best_seller' => 'boolean',
            'show_offer' => 'boolean',
            'show_festive' => 'boolean',
            'homepage_sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_category')->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CustomerReview::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function inventoryLogs(): HasMany
    {
        return $this->hasMany(InventoryLog::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->approved();
    }

    public function ratedApprovedReviews(): HasMany
    {
        return $this->approvedReviews()->whereNotNull('rating');
    }

    public function scopeWithApprovedReviewStats(Builder $query): Builder
    {
        return $query
            ->withCount(['approvedReviews'])
            ->withAvg('ratedApprovedReviews as approved_reviews_average_rating', 'rating');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeHomepageOrdered(Builder $query): Builder
    {
        return $query->orderByRaw('CASE WHEN homepage_sort_order IS NULL THEN 1 ELSE 0 END, homepage_sort_order ASC, id DESC');
    }

    public function scopeForHomepageSection(Builder $query, string $sectionKey): Builder
    {
        return match ($sectionKey) {
            'trending_now' => $query->where('show_trending', true),
            'new_arrivals' => $query->where('show_new_arrival', true),
            'best_sellers' => $query->where('show_best_seller', true),
            'offers' => $query->where('show_offer', true),
            'festive_collection' => $query->where('show_festive', true),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function getDisplayPriceAttribute(): string
    {
        return number_format((float) $this->sale_price ?: (float) $this->price, 2, '.', '');
    }

    public function getNameAttribute(mixed $value): mixed
    {
        return $this->translated('name') ?? $value;
    }

    public function getShortDescriptionAttribute(mixed $value): mixed
    {
        return $this->translated('short_description') ?? $value;
    }

    public function getLongDescriptionAttribute(mixed $value): mixed
    {
        return $this->translated('long_description') ?? $value;
    }

    public function getBadgeTextAttribute(mixed $value): mixed
    {
        return $this->translated('badge_text') ?? $value;
    }

    public function getHasSaleAttribute(): bool
    {
        return ! is_null($this->sale_price) && (float) $this->sale_price < (float) $this->price;
    }

    public function getResolvedMainImageUrlAttribute(): ?string
    {
        return static::resolveImageUrl($this->main_image);
    }

    public function getResolvedGalleryImageUrlsAttribute(): array
    {
        return collect($this->gallery_images ?? [])
            ->map(fn ($image) => static::resolveImageUrl($image))
            ->filter()
            ->values()
            ->all();
    }

    public function syncVariantStock(): void
    {
        $totalStock = (int) $this->variants()
            ->where('is_active', true)
            ->sum('stock_quantity');

        if ((int) $this->stock !== $totalStock || (int) $this->stock_quantity !== $totalStock || (bool) $this->is_out_of_stock !== ($totalStock <= 0)) {
            $this->forceFill([
                'stock' => $totalStock,
                'stock_quantity' => $totalStock,
                'is_out_of_stock' => $totalStock <= 0,
            ])->saveQuietly();
        }
    }

    public function stockStatusLabel(): string
    {
        if ($this->is_out_of_stock || (int) $this->stock_quantity <= 0) {
            return 'Out of Stock';
        }

        if ((int) $this->stock_quantity <= (int) $this->low_stock_threshold) {
            return 'Low Stock';
        }

        return 'In Stock';
    }

    public static function resolveImageUrl(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        if ($value === '' || Str::startsWith($value, ['data:image', 'data:video'])) {
            return null;
        }

        if (Str::startsWith($value, ['http://', 'https://'])) {
            $parts = parse_url($value);

            if (is_array($parts)) {
                $host = strtolower((string) ($parts['host'] ?? ''));
                $path = (string) ($parts['path'] ?? '');

                if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) && Str::startsWith($path, '/storage/')) {
                    return $path;
                }
            }

            return $value;
        }

        if (Str::startsWith($value, ['/storage/', 'storage/'])) {
            return Str::startsWith($value, '/') ? $value : '/' . $value;
        }

        return '/storage/' . ltrim($value, '/');
    }
}

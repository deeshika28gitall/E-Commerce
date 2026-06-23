<?php

namespace App\Models;

use App\Support\PageCms;
use App\Support\ReviewMediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReview extends Model
{
    protected $fillable = [
        'product_id',
        'rating',
        'name',
        'email',
        'phone',
        'city',
        'image',
        'review_message',
        'is_approved',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_approved', true);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_approved', false);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(CustomerReviewMedia::class, 'review_id')->orderBy('sort_order')->orderBy('id');
    }

    public function getResolvedImageUrlAttribute(): ?string
    {
        return ReviewMediaStorage::url($this->image) ?? PageCms::imageUrl($this->image);
    }

    public function getDisplayMediaItemsAttribute()
    {
        $items = $this->relationLoaded('media')
            ? $this->media
            : $this->media()->get();

        $mediaItems = $items->map(static function (CustomerReviewMedia $media): array {
            return [
                'id' => $media->id,
                'type' => $media->file_type,
                'url' => $media->resolved_file_url,
                'name' => $media->original_name,
                'sort_order' => $media->sort_order,
                'is_legacy' => false,
            ];
        });

        if ($this->image) {
            $legacyUrl = ReviewMediaStorage::url($this->image);

            if ($legacyUrl) {
                $mediaItems->push([
                    'id' => 'legacy-image',
                    'type' => 'image',
                    'url' => $legacyUrl,
                    'name' => 'Legacy review image',
                    'sort_order' => -1,
                    'is_legacy' => true,
                ]);
            }
        }

        return $mediaItems->sortBy('sort_order')->values();
    }

    public function getDisplayMediaCountAttribute(): int
    {
        return $this->display_media_items->count();
    }

    public function getPrimaryDisplayMediaAttribute(): ?array
    {
        return $this->display_media_items->first();
    }

    protected static function booted(): void
    {
        static::deleting(function (self $review): void {
            $review->loadMissing('media');

            foreach ($review->media as $media) {
                ReviewMediaStorage::delete($media->file_path);
            }

            ReviewMediaStorage::delete($review->image);
        });
    }
}

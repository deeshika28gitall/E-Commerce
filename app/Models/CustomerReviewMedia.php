<?php

namespace App\Models;

use App\Support\ReviewMediaStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReviewMedia extends Model
{
    protected $fillable = [
        'review_id',
        'file_path',
        'file_type',
        'original_name',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(CustomerReview::class, 'review_id');
    }

    public function getResolvedFileUrlAttribute(): ?string
    {
        return ReviewMediaStorage::url($this->file_path);
    }
}

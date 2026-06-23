<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PageContent extends Model
{
    use Translatable;

    protected $fillable = [
        'page_key',
        'section_key',
        'title',
        'short_description',
        'long_description',
        'button_text',
        'button_link',
        'image_url',
        'background_image_url',
        'badge_text',
        'stats_number',
        'stats_label',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'display_order',
        'is_active',
        'extra_data',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_active' => 'boolean',
            'extra_data' => 'array',
        ];
    }

    public function scopeForPage(Builder $query, string $pageKey): Builder
    {
        return $query->where('page_key', $pageKey);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}

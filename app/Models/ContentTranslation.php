<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContentTranslation extends Model
{
    protected $table = 'translations';

    protected $fillable = [
        'translatable_type',
        'translatable_id',
        'locale',
        'field',
        'source_text_hash',
        'source_locale',
        'target_locale',
        'value',
        'translated_text',
        'provider',
        'last_translated_at',
    ];

    protected function casts(): array
    {
        return [
            'last_translated_at' => 'datetime',
        ];
    }

    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }
}

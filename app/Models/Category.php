<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    use Translatable;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'hero_image',
    ];

    public function getNameAttribute(mixed $value): mixed
    {
        return $this->translated('name') ?? $value;
    }

    public function getDescriptionAttribute(mixed $value): mixed
    {
        return $this->translated('description') ?? $value;
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_category')->withTimestamps();
    }
}

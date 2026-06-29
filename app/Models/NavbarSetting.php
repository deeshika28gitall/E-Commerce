<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavbarSetting extends Model
{
    protected $fillable = [
        'show_logo',
        'show_brand_name',
        'show_brand_tagline',
        'delivery_enabled',
        'delivery_label',
        'delivery_default_text',
        'delivery_action_text',
        'search_enabled',
        'search_placeholder',
        'search_button_text',
        'language_selector_enabled',
        'account_enabled',
        'wishlist_enabled',
        'cart_enabled',
    ];

    protected function casts(): array
    {
        return [
            'show_logo' => 'boolean',
            'show_brand_name' => 'boolean',
            'show_brand_tagline' => 'boolean',
            'delivery_enabled' => 'boolean',
            'search_enabled' => 'boolean',
            'language_selector_enabled' => 'boolean',
            'account_enabled' => 'boolean',
            'wishlist_enabled' => 'boolean',
            'cart_enabled' => 'boolean',
        ];
    }
}

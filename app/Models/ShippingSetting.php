<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingSetting extends Model
{
    public const METHOD_FLAT_RATE = 'flat_rate';
    public const METHOD_FREE_SHIPPING = 'free_shipping';
    public const METHOD_LOCAL_DELIVERY = 'local_delivery';
    public const METHOD_STORE_PICKUP = 'store_pickup';

    protected $fillable = [
        'default_method',
        'flat_rate',
        'free_shipping_enabled',
        'free_shipping_minimum_order',
        'local_delivery_enabled',
        'store_pickup_enabled',
        'currency',
        'estimated_delivery_days',
        'shipping_tax_included',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'flat_rate' => 'decimal:2',
            'free_shipping_enabled' => 'boolean',
            'free_shipping_minimum_order' => 'decimal:2',
            'local_delivery_enabled' => 'boolean',
            'store_pickup_enabled' => 'boolean',
            'estimated_delivery_days' => 'integer',
            'shipping_tax_included' => 'boolean',
            'is_enabled' => 'boolean',
        ];
    }

    public static function methods(): array
    {
        return [
            self::METHOD_FLAT_RATE => 'Flat Rate',
            self::METHOD_FREE_SHIPPING => 'Free Shipping',
            self::METHOD_LOCAL_DELIVERY => 'Local Delivery',
            self::METHOD_STORE_PICKUP => 'Store Pickup',
        ];
    }
}

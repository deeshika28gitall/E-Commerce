<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourierIntegration extends Model
{
    public const PROVIDER_SHIPROCKET = 'shiprocket';
    public const PROVIDER_DELHIVERY = 'delhivery';
    public const PROVIDER_BLUE_DART = 'blue_dart';
    public const PROVIDER_DTDC = 'dtdc';
    public const PROVIDER_XPRESSBEES = 'xpressbees';

    protected $fillable = [
        'provider',
        'name',
        'is_enabled',
        'api_base_url',
        'api_key',
        'api_secret',
        'client_id',
        'client_secret',
        'webhook_secret',
        'environment',
    ];

    protected $hidden = [
        'api_key',
        'api_secret',
        'client_secret',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'api_key' => 'encrypted',
            'api_secret' => 'encrypted',
            'client_secret' => 'encrypted',
            'webhook_secret' => 'encrypted',
        ];
    }

    public static function providers(): array
    {
        return [
            self::PROVIDER_SHIPROCKET => 'Shiprocket',
            self::PROVIDER_DELHIVERY => 'Delhivery',
            self::PROVIDER_BLUE_DART => 'Blue Dart',
            self::PROVIDER_DTDC => 'DTDC',
            self::PROVIDER_XPRESSBEES => 'Xpressbees',
        ];
    }
}

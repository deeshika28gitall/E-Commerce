<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class NavbarLink extends Model
{
    protected $fillable = [
        'key',
        'label',
        'destination',
        'sort_order',
        'is_active',
        'opens_new_tab',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'opens_new_tab' => 'boolean',
        ];
    }

    public function resolvedUrl(): string
    {
        if ($this->key === 'offers' && Route::has('offers.index')) {
            return route('offers.index');
        }

        return self::resolveDestination($this->destination);
    }

    public static function resolveDestination(?string $destination): string
    {
        $destination = trim((string) $destination);

        if ($destination === '') {
            return url('/');
        }

        if (Str::startsWith($destination, 'route:')) {
            $parts = explode(':', $destination, 3);
            $routeName = $parts[1] ?? '';
            $parameters = isset($parts[2]) && $parts[2] !== '' ? explode(',', $parts[2]) : [];

            if ($routeName !== '' && Route::has($routeName)) {
                return route($routeName, $parameters);
            }
        }

        if (Str::startsWith($destination, ['http://', 'https://', '/'])) {
            return $destination;
        }

        return url('/' . ltrim($destination, '/'));
    }
}

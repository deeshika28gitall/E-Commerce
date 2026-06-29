<?php

use Carbon\Carbon;
use Carbon\CarbonInterface;

if (! function_exists('ist_datetime')) {
    function ist_datetime(mixed $date, string $fallback = '-'): string
    {
        if (blank($date)) {
            return $fallback;
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $date->copy()->setTimezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A');
    }
}

if (! function_exists('ist_date')) {
    function ist_date(mixed $date, string $fallback = '-'): string
    {
        if (blank($date)) {
            return $fallback;
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $date->copy()->setTimezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y');
    }
}

if (! function_exists('ist_time')) {
    function ist_time(mixed $date, string $fallback = '-'): string
    {
        if (blank($date)) {
            return $fallback;
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $date->copy()->setTimezone(config('app.timezone', 'Asia/Kolkata'))->format('h:i A');
    }
}

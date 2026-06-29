<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompanyAssetStorage
{
    public static function store(UploadedFile $file): string
    {
        return $file->store('company', 'public');
    }

    public static function url(?string $path): ?string
    {
        $clean = self::normalizePath($path);

        if ($clean === null) {
            return null;
        }

        if (Str::startsWith($clean, ['data:image'])) {
            return $clean;
        }

        if (self::isAbsoluteUrl($clean) && ! self::isStorageUrl($clean)) {
            return $clean;
        }

        $clean = self::storagePath($clean);

        if ($clean === null) {
            return null;
        }

        $url = Storage::disk('public')->url($clean);
        $path = parse_url($url, PHP_URL_PATH);

        return $path ?: $url;
    }

    public static function delete(?string $path): void
    {
        $clean = self::storagePath($path);

        if ($clean === null) {
            return;
        }

        Storage::disk('public')->delete($clean);
    }

    public static function storagePath(?string $path): ?string
    {
        $clean = self::normalizePath($path);

        if ($clean === null || Str::startsWith($clean, ['data:image'])) {
            return null;
        }

        if (self::isAbsoluteUrl($clean)) {
            if (! self::isStorageUrl($clean)) {
                return null;
            }

            $clean = parse_url($clean, PHP_URL_PATH) ?: '';
        }

        $clean = str_replace('\\', '/', ltrim($clean, '/'));
        $clean = Str::replaceFirst('storage/app/public/', '', $clean);
        $clean = Str::replaceFirst('app/public/', '', $clean);
        $clean = Str::replaceFirst('public/', '', $clean);

        if (Str::startsWith($clean, 'storage/')) {
            $clean = Str::after($clean, 'storage/');
        }

        return $clean === '' ? null : $clean;
    }

    private static function normalizePath(?string $path): ?string
    {
        $clean = trim((string) $path);

        return $clean === '' ? null : $clean;
    }

    private static function isAbsoluteUrl(string $path): bool
    {
        return Str::startsWith($path, ['http://', 'https://']);
    }

    private static function isStorageUrl(string $path): bool
    {
        $urlPath = parse_url($path, PHP_URL_PATH);

        return is_string($urlPath) && Str::startsWith(ltrim($urlPath, '/'), 'storage/');
    }
}

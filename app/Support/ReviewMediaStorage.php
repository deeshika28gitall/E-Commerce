<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReviewMediaStorage
{
    public static function storeImage(UploadedFile $file): string
    {
        return self::store($file, 'customer-reviews/images', 'review-image');
    }

    public static function storeVideo(UploadedFile $file): string
    {
        return self::store($file, 'customer-reviews/videos', 'review-video');
    }

    public static function url(?string $path): ?string
    {
        $clean = self::normalizePath($path);

        if ($clean === null) {
            return null;
        }

        if (Str::startsWith($clean, ['data:image', 'data:video'])) {
            return $clean;
        }

        if (self::isAbsoluteUrl($clean)) {
            $parsedPath = parse_url($clean, PHP_URL_PATH) ?: '';
            $clean = ltrim($parsedPath, '/');
        }

        $clean = self::normalizeStoragePath($clean);

        if ($clean === null) {
            return null;
        }

        return '/storage/' . ltrim($clean, '/');
    }

    public static function delete(?string $path): void
    {
        $clean = self::normalizePath($path);

        if ($clean === null) {
            return;
        }

        if (Str::startsWith($clean, ['data:image', 'data:video'])) {
            return;
        }

        if (self::isAbsoluteUrl($clean)) {
            $parsedPath = parse_url($clean, PHP_URL_PATH) ?: '';
            $clean = ltrim($parsedPath, '/');
        }

        $clean = self::normalizeStoragePath($clean);

        if ($clean === null) {
            return;
        }

        Storage::disk('public')->delete(ltrim($clean, '/'));
    }

    private static function store(UploadedFile $file, string $directory, string $prefix): string
    {
        $base = Str::slug($prefix) ?: 'image';
        $extension = $file->extension() ?: $file->guessExtension() ?: 'jpg';
        $filename = $base.'-'.Str::random(12).'.'.$extension;

        return $file->storePubliclyAs($directory, $filename, 'public');
    }

    private static function normalizePath(?string $path): ?string
    {
        $clean = trim((string) $path);

        return $clean === '' ? null : $clean;
    }

    private static function normalizeStoragePath(?string $path): ?string
    {
        $clean = self::normalizePath($path);

        if ($clean === null) {
            return null;
        }

        $clean = ltrim($clean, '/');
        $clean = Str::replaceFirst('storage/app/public/', '', $clean);
        $clean = Str::replaceFirst('app/public/', '', $clean);

        if (Str::startsWith($clean, 'storage/')) {
            $clean = Str::after($clean, 'storage/');
        }

        return $clean === '' ? null : $clean;
    }

    private static function isAbsoluteUrl(string $path): bool
    {
        return Str::startsWith($path, ['http://', 'https://']);
    }
}

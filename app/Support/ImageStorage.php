<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ImageStorage
{
    public static function store(UploadedFile $file, string $directory, string $prefix): string
    {
        $base = Str::slug($prefix);

        if ($base === '') {
            $base = 'image';
        }

        $filename = $base . '-' . Str::random(10) . '.' . ($file->extension() ?: $file->guessExtension() ?: 'jpg');

        return $file->storePubliclyAs($directory, $filename, 'public');
    }
}

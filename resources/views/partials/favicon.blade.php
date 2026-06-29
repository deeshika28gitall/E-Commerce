@php
    $faviconCompany = $company ?? app(\App\Services\CompanyProfileService::class)->current();
    $faviconUrl = $faviconCompany?->faviconUrl();
    $faviconVersion = $faviconCompany?->updated_at?->timestamp;

    if ($faviconUrl) {
        $faviconStoragePath = \App\Support\CompanyAssetStorage::storagePath($faviconCompany->favicon_path ?? null);

        if ($faviconStoragePath) {
            $faviconFile = storage_path('app/public/' . $faviconStoragePath);
            $faviconVersion = is_file($faviconFile) ? filemtime($faviconFile) : $faviconVersion;
        }
    } else {
        $faviconUrl = '/favicon.ico';
        $fallbackFavicon = public_path('favicon.ico');
        $faviconVersion = is_file($fallbackFavicon) ? filemtime($fallbackFavicon) : time();
    }

    $faviconUrlWithVersion = $faviconUrl . (str_contains($faviconUrl, '?') ? '&' : '?') . 'v=' . $faviconVersion;
@endphp

<link rel="icon" href="{{ $faviconUrlWithVersion }}">
<link rel="shortcut icon" href="{{ $faviconUrlWithVersion }}">
<link rel="apple-touch-icon" href="{{ $faviconUrlWithVersion }}">

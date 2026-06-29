<?php

namespace Tests\Unit;

use App\Support\CompanyAssetStorage;
use Tests\TestCase;

class CompanyAssetStorageTest extends TestCase
{
    public function test_it_resolves_public_disk_paths_to_request_relative_storage_urls(): void
    {
        $this->assertSame('/storage/company/logo.png', CompanyAssetStorage::url('company/logo.png'));
        $this->assertSame('/storage/company/logo.png', CompanyAssetStorage::url('/storage/company/logo.png'));
        $this->assertSame('/storage/company/logo.png', CompanyAssetStorage::url('public/company/logo.png'));
        $this->assertSame('/storage/company/logo.png', CompanyAssetStorage::url('storage/app/public/company/logo.png'));
    }

    public function test_it_preserves_external_image_urls(): void
    {
        $url = 'https://cdn.example.com/brand/favicon.svg';

        $this->assertSame($url, CompanyAssetStorage::url($url));
    }

    public function test_it_returns_clean_storage_paths_for_deletion(): void
    {
        $this->assertSame('company/favicon.ico', CompanyAssetStorage::storagePath('/storage/company/favicon.ico'));
        $this->assertSame('company/favicon.ico', CompanyAssetStorage::storagePath('http://localhost/storage/company/favicon.ico'));
        $this->assertNull(CompanyAssetStorage::storagePath('https://cdn.example.com/brand/favicon.ico'));
    }
}

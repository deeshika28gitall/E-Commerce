<?php

namespace App\Services;

use App\Models\NavbarLink;
use App\Models\NavbarSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NavbarSettingsService
{
    private ?NavbarSetting $cachedSetting = null;

    /** @var \Illuminate\Support\Collection<int, \App\Models\NavbarLink>|null */
    private ?Collection $cachedLinks = null;

    public function current(): NavbarSetting
    {
        if ($this->cachedSetting instanceof NavbarSetting) {
            return $this->cachedSetting;
        }

        if ($this->hasTable('navbar_settings')) {
            $setting = NavbarSetting::query()->latest('id')->first();

            if ($setting) {
                return $this->cachedSetting = $setting;
            }
        }

        return $this->cachedSetting = new NavbarSetting($this->defaultSettings());
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\NavbarLink>
     */
    public function links(bool $activeOnly = false): Collection
    {
        if ($this->cachedLinks === null) {
            $this->cachedLinks = $this->hasTable('navbar_links')
                ? NavbarLink::query()->orderBy('sort_order')->orderBy('id')->get()
                : collect($this->defaultLinks());
        }

        return $activeOnly
            ? $this->cachedLinks->filter(fn (NavbarLink $link) => $link->is_active)->values()
            : $this->cachedLinks;
    }

    public function clear(): void
    {
        $this->cachedSetting = null;
        $this->cachedLinks = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultSettings(): array
    {
        return [
            'show_logo' => true,
            'show_brand_name' => true,
            'show_brand_tagline' => true,
            'delivery_enabled' => true,
            'delivery_label' => __('storefront.nav.delivering_to'),
            'delivery_default_text' => 'India',
            'delivery_action_text' => __('storefront.nav.update_location'),
            'search_enabled' => true,
            'search_placeholder' => __('storefront.nav.search_placeholder'),
            'search_button_text' => __('storefront.nav.search_button'),
            'language_selector_enabled' => true,
            'account_enabled' => true,
            'wishlist_enabled' => true,
            'cart_enabled' => true,
        ];
    }

    /**
     * @return list<\App\Models\NavbarLink>
     */
    private function defaultLinks(): array
    {
        return [
            new NavbarLink(['key' => 'women', 'label' => 'Women', 'destination' => 'route:categories.show:women', 'sort_order' => 10, 'is_active' => true]),
            new NavbarLink(['key' => 'men', 'label' => 'Men', 'destination' => 'route:categories.show:men', 'sort_order' => 20, 'is_active' => true]),
            new NavbarLink(['key' => 'new-arrivals', 'label' => __('storefront.nav.new_arrivals'), 'destination' => 'route:categories.show:new-arrivals', 'sort_order' => 30, 'is_active' => true]),
            new NavbarLink(['key' => 'offers', 'label' => __('storefront.nav.offers'), 'destination' => 'route:offers.index', 'sort_order' => 40, 'is_active' => true]),
        ];
    }

    private function hasTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NavbarLink;
use App\Models\NavbarSetting;
use App\Services\NavbarSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminNavbarSettingController extends Controller
{
    public function edit(NavbarSettingsService $navbarSettings): View
    {
        return view('admin.settings.navbar', [
            'setting' => $navbarSettings->current(),
            'links' => $navbarSettings->links(),
        ]);
    }

    public function update(Request $request, NavbarSettingsService $navbarSettings): RedirectResponse
    {
        $validated = $request->validate([
            'show_logo' => ['nullable', 'boolean'],
            'show_brand_name' => ['nullable', 'boolean'],
            'show_brand_tagline' => ['nullable', 'boolean'],
            'delivery_enabled' => ['nullable', 'boolean'],
            'delivery_label' => ['nullable', 'string', 'max:80'],
            'delivery_default_text' => ['nullable', 'string', 'max:120'],
            'delivery_action_text' => ['nullable', 'string', 'max:80'],
            'search_enabled' => ['nullable', 'boolean'],
            'search_placeholder' => ['nullable', 'string', 'max:160'],
            'search_button_text' => ['nullable', 'string', 'max:40'],
            'language_selector_enabled' => ['nullable', 'boolean'],
            'account_enabled' => ['nullable', 'boolean'],
            'wishlist_enabled' => ['nullable', 'boolean'],
            'cart_enabled' => ['nullable', 'boolean'],
            'links' => ['nullable', 'array'],
            'links.*.id' => ['nullable', 'integer'],
            'links.*.key' => ['nullable', 'string', Rule::in(['women', 'men', 'new-arrivals', 'offers'])],
            'links.*.label' => ['nullable', 'string', 'max:80'],
            'links.*.destination' => ['nullable', 'string', 'max:2048'],
            'links.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'links.*.is_active' => ['nullable', 'boolean'],
            'links.*.opens_new_tab' => ['nullable', 'boolean'],
        ]);

        $setting = NavbarSetting::query()->latest('id')->first() ?: new NavbarSetting();
        $setting->fill([
            'show_logo' => $request->boolean('show_logo'),
            'show_brand_name' => $request->boolean('show_brand_name'),
            'show_brand_tagline' => $request->boolean('show_brand_tagline'),
            'delivery_enabled' => $request->boolean('delivery_enabled'),
            'delivery_label' => $this->fallback($validated['delivery_label'] ?? null, 'Delivering to'),
            'delivery_default_text' => $this->fallback($validated['delivery_default_text'] ?? null, 'India'),
            'delivery_action_text' => $this->fallback($validated['delivery_action_text'] ?? null, 'Update location'),
            'search_enabled' => $request->boolean('search_enabled'),
            'search_placeholder' => $this->fallback($validated['search_placeholder'] ?? null, 'Search products'),
            'search_button_text' => $this->fallback($validated['search_button_text'] ?? null, 'Search'),
            'language_selector_enabled' => $request->boolean('language_selector_enabled'),
            'account_enabled' => $request->boolean('account_enabled'),
            'wishlist_enabled' => $request->boolean('wishlist_enabled'),
            'cart_enabled' => $request->boolean('cart_enabled'),
        ])->save();

        $seenIds = [];

        foreach (($validated['links'] ?? []) as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $destination = trim((string) ($row['destination'] ?? ''));

            if ($label === '' && $destination === '') {
                continue;
            }

            $link = ! empty($row['id'])
                ? NavbarLink::query()->find((int) $row['id'])
                : new NavbarLink();

            if (! $link) {
                $link = new NavbarLink();
            }

            $link->fill([
                'key' => $row['key'] ?? null,
                'label' => $this->fallback($label, 'Link'),
                'destination' => $this->fallback($destination, '/'),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? false),
                'opens_new_tab' => (bool) ($row['opens_new_tab'] ?? false),
            ])->save();

            $seenIds[] = $link->id;
        }

        if ($seenIds !== []) {
            NavbarLink::query()->whereNotIn('id', $seenIds)->whereNull('key')->delete();
        }

        $navbarSettings->clear();

        return redirect()
            ->route('admin.settings.navbar.edit')
            ->with('admin_success', 'Navbar settings saved successfully.');
    }

    private function fallback(?string $value, string $fallback): string
    {
        $value = trim((string) $value);

        return $value === '' ? $fallback : $value;
    }
}

@extends('layouts.admin')

@section('page_title', 'Navbar Settings')
@section('heading', 'Navbar settings')

@section('content')
@php
    $links = collect(old('links', $links->map(fn ($link) => [
        'id' => $link->id,
        'key' => $link->key,
        'label' => $link->label,
        'destination' => $link->destination,
        'sort_order' => $link->sort_order,
        'is_active' => $link->is_active,
        'opens_new_tab' => $link->opens_new_tab,
    ])->all()))->values();

    $blankRows = max(2, 6 - $links->count());
@endphp

<form class="admin-form payment-settings-form navbar-settings-form" action="{{ route('admin.settings.navbar.update') }}" method="POST">
    @csrf
    @method('PUT')

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card navbar-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Brand Area</h2>
            </div>
        </div>

        <div class="navbar-toggle-grid">
            @foreach ([
                'show_logo' => 'Show Logo',
                'show_brand_name' => 'Show Brand Name',
                'show_brand_tagline' => 'Show Brand Tagline',
            ] as $field => $label)
                <label class="payment-switch-row form-check form-switch navbar-toggle-card">
                    <span>
                        <strong>{{ $label }}</strong>
                    </span>
                    <input class="form-check-input" type="checkbox" role="switch" name="{{ $field }}" value="1" @checked(old($field, $setting->{$field}))>
                </label>
            @endforeach
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card navbar-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Delivery Block</h2>
            </div>
        </div>

        <div class="navbar-field-grid navbar-field-grid--four">
            <label class="payment-switch-row form-check form-switch navbar-toggle-card">
                <span>
                    <strong>Enable Delivery Block</strong>
                </span>
                <input class="form-check-input" type="checkbox" role="switch" name="delivery_enabled" value="1" @checked(old('delivery_enabled', $setting->delivery_enabled))>
            </label>

            <div class="payment-field">
                <label for="delivery-label">Default Delivery Label</label>
                <input id="delivery-label" name="delivery_label" value="{{ old('delivery_label', $setting->delivery_label) }}">
                @error('delivery_label') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="delivery-default-text">Default Delivery Text</label>
                <input id="delivery-default-text" name="delivery_default_text" value="{{ old('delivery_default_text', $setting->delivery_default_text) }}">
                @error('delivery_default_text') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="delivery-action-text">Delivery Action Text</label>
                <input id="delivery-action-text" name="delivery_action_text" value="{{ old('delivery_action_text', $setting->delivery_action_text) }}">
                @error('delivery_action_text') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card navbar-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Search</h2>
            </div>
        </div>

        <div class="navbar-field-grid navbar-field-grid--three">
            <label class="payment-switch-row form-check form-switch navbar-toggle-card">
                <span>
                    <strong>Enable Search Bar</strong>
                </span>
                <input class="form-check-input" type="checkbox" role="switch" name="search_enabled" value="1" @checked(old('search_enabled', $setting->search_enabled))>
            </label>

            <div class="payment-field">
                <label for="search-placeholder">Search Placeholder Text</label>
                <input id="search-placeholder" name="search_placeholder" value="{{ old('search_placeholder', $setting->search_placeholder) }}">
                @error('search_placeholder') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="search-button-text">Search Button Text</label>
                <input id="search-button-text" name="search_button_text" value="{{ old('search_button_text', $setting->search_button_text) }}">
                @error('search_button_text') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card navbar-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Menu Links</h2>
            </div>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table admin-table--navbar-links">
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>URL / Route</th>
                        <th>Sort</th>
                        <th>Active</th>
                        <th>New Tab</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($links as $index => $link)
                        <tr>
                            <td>
                                <input type="hidden" name="links[{{ $index }}][id]" value="{{ $link['id'] ?? '' }}">
                                <input type="hidden" name="links[{{ $index }}][key]" value="{{ $link['key'] ?? '' }}">
                                <input name="links[{{ $index }}][label]" value="{{ $link['label'] ?? '' }}">
                            </td>
                            <td><input name="links[{{ $index }}][destination]" value="{{ $link['destination'] ?? '' }}"></td>
                            <td><input type="number" name="links[{{ $index }}][sort_order]" value="{{ $link['sort_order'] ?? 0 }}" min="0"></td>
                            <td><input class="admin-toggle-switch" type="checkbox" role="switch" name="links[{{ $index }}][is_active]" value="1" @checked((bool) ($link['is_active'] ?? true))></td>
                            <td><input class="admin-toggle-switch" type="checkbox" role="switch" name="links[{{ $index }}][opens_new_tab]" value="1" @checked((bool) ($link['opens_new_tab'] ?? false))></td>
                        </tr>
                    @endforeach

                    @for ($i = 0; $i < $blankRows; $i++)
                        @php $index = $links->count() + $i; @endphp
                        <tr>
                            <td><input name="links[{{ $index }}][label]" value=""></td>
                            <td><input name="links[{{ $index }}][destination]" value="" placeholder="/contact"></td>
                            <td><input type="number" name="links[{{ $index }}][sort_order]" value="{{ 50 + ($i * 10) }}" min="0"></td>
                            <td><input class="admin-toggle-switch" type="checkbox" role="switch" name="links[{{ $index }}][is_active]" value="1"></td>
                            <td><input class="admin-toggle-switch" type="checkbox" role="switch" name="links[{{ $index }}][opens_new_tab]" value="1"></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        @error('links.*.label') <p class="admin-field-error mt-3">{{ $message }}</p> @enderror
        @error('links.*.destination') <p class="admin-field-error mt-3">{{ $message }}</p> @enderror
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card navbar-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <h2>Action Icons</h2>
            </div>
        </div>

        <div class="navbar-toggle-grid navbar-toggle-grid--actions">
            @foreach ([
                'language_selector_enabled' => 'Language Selector',
                'account_enabled' => 'Account Dropdown',
                'wishlist_enabled' => 'Wishlist Icon',
                'cart_enabled' => 'Cart Icon',
            ] as $field => $label)
                <label class="payment-switch-row form-check form-switch navbar-toggle-card">
                    <span>
                        <strong>{{ $label }}</strong>
                    </span>
                    <input class="form-check-input" type="checkbox" role="switch" name="{{ $field }}" value="1" @checked(old($field, $setting->{$field}))>
                </label>
            @endforeach
        </div>
    </section>

    <div class="admin-card payment-settings-footer navbar-settings-footer">
        <button type="submit">Save navbar settings</button>
    </div>
</form>
@endsection

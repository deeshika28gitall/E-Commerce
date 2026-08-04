@extends('layouts.admin')

@section('page_title', 'Company Information')
@section('heading', 'Company information')

@section('content')
@php
    $socialLinks = $setting->social_links ?? [];
@endphp

<form class="admin-form payment-settings-form" action="{{ route('admin.settings.company.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Business Information</p>
                <h2>Brand identity</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            <div class="payment-field">
                <label for="company-name">Company Name</label>
                <input id="company-name" name="company_name" value="{{ old('company_name', $setting->company_name) }}" required>
                @error('company_name') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="brand-tagline">Brand Tagline</label>
                <input id="brand-tagline" name="brand_tagline" value="{{ old('brand_tagline', $setting->brand_tagline) }}">
                @error('brand_tagline') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="logo">Logo</label>
                <input id="logo" type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml" data-company-image-input data-company-image-target="company-logo-preview">
                <div class="company-image-preview company-image-preview--logo" data-company-image-preview="company-logo-preview">
                    <p class="company-image-preview-title">Current Logo Preview</p>
                    <div class="company-image-preview-frame">
                        <img
                            src="{{ $setting->logoUrl() ?: '' }}"
                            alt="Company logo preview"
                            data-company-image-preview-img
                            @unless($setting->logoUrl()) hidden @endunless
                        >
                        <span class="company-image-preview-empty" data-company-image-preview-empty @if($setting->logoUrl()) hidden @endif>No logo uploaded</span>
                    </div>
                </div>
                @error('logo') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="payment-field">
                <label for="favicon">Favicon</label>
                <input id="favicon" type="file" name="favicon" accept=".png,.jpg,.jpeg,.webp,.svg,.ico,image/png,image/jpeg,image/webp,image/svg+xml,image/x-icon,image/vnd.microsoft.icon" data-company-image-input data-company-image-target="company-favicon-preview">
                <div class="company-image-preview company-image-preview--favicon" data-company-image-preview="company-favicon-preview">
                    <p class="company-image-preview-title">Current Favicon Preview</p>
                    <div class="company-image-preview-frame">
                        <img
                            src="{{ $setting->faviconUrl() ?: '' }}"
                            alt="Company favicon preview"
                            data-company-image-preview-img
                            @unless($setting->faviconUrl()) hidden @endunless
                        >
                        <span class="company-image-preview-empty" data-company-image-preview-empty @if($setting->faviconUrl()) hidden @endif>No favicon uploaded</span>
                    </div>
                </div>
                @error('favicon') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>


    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Contact Information</p>
                <h2>Customer contact</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            @foreach ([
                'support_email' => ['Support Email', 'email'],
                'sales_email' => ['Sales Email', 'email'],
            ] as $field => [$label, $type])
                <div class="payment-field">
                    <label for="{{ str_replace('_', '-', $field) }}">{{ $label }}</label>
                    <input id="{{ str_replace('_', '-', $field) }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $setting->{$field}) }}">
                    @error($field) <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Phone Numbers</p>
                <h2>Business phone lines</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            @foreach ([
                'primary_phone_number' => ['Primary Phone', true, $setting->primaryPhoneNumber()],
                'secondary_phone_number' => ['Secondary Phone', false, $setting->secondary_phone_number],
                'toll_free_number' => ['Toll-Free Number', false, $setting->toll_free_number],
            ] as $field => [$label, $required, $value])
                <div class="payment-field">
                    <label for="{{ str_replace('_', '-', $field) }}">{{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif</label>
                    <input id="{{ str_replace('_', '-', $field) }}" name="{{ $field }}" value="{{ old($field, $value) }}" @required($required) inputmode="tel">
                    @error($field) <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">WhatsApp</p>
                <h2>Messaging numbers</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            @foreach ([
                'primary_whatsapp_number' => ['Primary WhatsApp', $setting->primaryWhatsAppNumber()],
                'secondary_whatsapp_number' => ['Secondary WhatsApp', $setting->secondary_whatsapp_number],
            ] as $field => [$label, $value])
                <div class="payment-field">
                    <label for="{{ str_replace('_', '-', $field) }}">{{ $label }}</label>
                    <input id="{{ str_replace('_', '-', $field) }}" name="{{ $field }}" value="{{ old($field, $value) }}" inputmode="tel">
                    @error($field) <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Address</p>
                <h2>Registered / customer-facing address</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            @foreach ([
                'address_line_1' => 'Address Line 1',
                'address_line_2' => 'Address Line 2',
                'city' => 'City',
                'state' => 'State',
                'country' => 'Country',
                'pincode' => 'Pincode',
            ] as $field => $label)
                <div class="payment-field">
                    <label for="{{ str_replace('_', '-', $field) }}">{{ $label }}</label>
                    <input id="{{ str_replace('_', '-', $field) }}" name="{{ $field }}" value="{{ old($field, $setting->{$field}) }}">
                    @error($field) <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card mb-4">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Business Details</p>
                <h2>Legal and support details</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            @foreach ([
                'website' => ['Website', 'url'],
                'gst_number' => ['GST Number', 'text'],
                'cin_number' => ['CIN Number', 'text'],
                'support_hours' => ['Support Hours', 'text'],
            ] as $field => [$label, $type])
                <div class="payment-field">
                    <label for="{{ str_replace('_', '-', $field) }}">{{ $label }}</label>
                    <input id="{{ str_replace('_', '-', $field) }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $setting->{$field}) }}">
                    @error($field) <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Social Media Links</p>
                <h2>Public profiles</h2>
            </div>
        </div>
        <div class="payment-settings-grid">
            @foreach ([
                'instagram' => 'Instagram URL',
                'facebook' => 'Facebook URL',
                'youtube' => 'YouTube URL',
                'linkedin' => 'LinkedIn URL',
                'x' => 'X / Twitter URL',
                'pinterest' => 'Pinterest URL',
            ] as $key => $label)
                <div class="payment-field">
                    <label for="social-{{ $key }}">{{ $label }}</label>
                    <input id="social-{{ $key }}" type="url" name="social_links[{{ $key }}]" value="{{ old("social_links.$key", $socialLinks[$key] ?? '') }}">
                    @error("social_links.$key") <p class="admin-field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <div class="admin-card payment-settings-footer mt-4">
        <button type="submit">Save company information</button>
    </div>
</form>
@endsection

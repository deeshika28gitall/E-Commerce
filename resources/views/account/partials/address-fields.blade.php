@php
    $prefix = $address?->id ? 'address-'.$address->id.'-' : 'new-address-';
@endphp

<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}full-name">Full name</label>
    <input id="{{ $prefix }}full-name" name="full_name" class="form-control @error('full_name') is-invalid @enderror" value="{{ old('full_name', $address?->full_name ?? auth()->user()->display_name) }}" required>
    @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}phone">Phone</label>
    <input id="{{ $prefix }}phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $address?->phone ?? auth()->user()->mobile) }}" required>
    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-12">
    <label class="form-label" for="{{ $prefix }}address-line-1">Address</label>
    <input id="{{ $prefix }}address-line-1" name="address_line_1" class="form-control @error('address_line_1') is-invalid @enderror" value="{{ old('address_line_1', $address?->address_line_1) }}" required>
    @error('address_line_1') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-12">
    <label class="form-label" for="{{ $prefix }}address-line-2">Address line 2</label>
    <input id="{{ $prefix }}address-line-2" name="address_line_2" class="form-control @error('address_line_2') is-invalid @enderror" value="{{ old('address_line_2', $address?->address_line_2) }}">
    @error('address_line_2') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}city">City</label>
    <input id="{{ $prefix }}city" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $address?->city) }}" required>
    @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}state">State</label>
    <input id="{{ $prefix }}state" name="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state', $address?->state) }}" required>
    @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}country">Country</label>
    <input id="{{ $prefix }}country" name="country" class="form-control @error('country') is-invalid @enderror" value="{{ old('country', $address?->country ?? 'India') }}" required>
    @error('country') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}postal-code">Pincode</label>
    <input id="{{ $prefix }}postal-code" name="postal_code" class="form-control @error('postal_code') is-invalid @enderror" value="{{ old('postal_code', $address?->postal_code) }}" required>
    @error('postal_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
<div class="col-12">
    <label class="checkout-default-toggle">
        <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $defaultChecked))>
        <span>Use as default delivery address</span>
    </label>
</div>

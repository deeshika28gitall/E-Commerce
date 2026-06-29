@extends('layouts.app')

@section('page_title', 'Checkout | Aaranya Fashion')
@section('meta_description', 'Complete your Aaranya order with cash on delivery.')

@section('content')
@php
    $tCheckout = static fn (string $key) => __('storefront.checkout.' . $key);
    $addressMode = old('address_mode', $selectedAddress ? 'selected' : 'new');
    $selectedAddressId = old('selected_address_id', $selectedAddress?->id);
    $addressField = fn (string $field, mixed $fallback = '') => old($field, $selectedAddress?->{$field} ?? $fallback);
    $savedAddressPayload = $savedAddresses->map(fn ($address) => [
        'id' => $address->id,
        'full_name' => $address->full_name,
        'phone' => $address->phone,
        'address_line_1' => $address->address_line_1,
        'address_line_2' => $address->address_line_2,
        'city' => $address->city,
        'state' => $address->state,
        'country' => $address->country,
        'postal_code' => $address->postal_code,
        'is_default' => (bool) $address->is_default,
    ])->values();
@endphp

<section class="container py-4 py-lg-5 checkout-page">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">{{ $tCheckout('checkout') }}</span>
            <h1 class="section-title mb-0">{{ $tCheckout('complete_your_order') }}</h1>
            <p class="meta-note mb-0 mt-2">Choose from the available payment methods configured by the store.</p>
        </div>
        <a href="{{ route('cart.index') }}" class="btn btn-outline-dark rounded-pill px-4">{{ $tCheckout('back_to_cart') }}</a>
    </div>

    @if ($errors->has('cart'))
        <div class="alert alert-danger">{{ $errors->first('cart') }}</div>
    @endif

    <form id="checkout-coupon-apply-form" action="{{ route('checkout.coupon.apply') }}" method="POST">
        @csrf
        <input type="hidden" name="coupon_code" id="checkout-coupon-apply-value" value="{{ old('coupon_code', $couponQuote['code'] ?? $suggestedCouponCode ?? '') }}">
    </form>
    <form id="checkout-coupon-remove-form" action="{{ route('checkout.coupon.remove') }}" method="POST">
        @csrf
        @method('DELETE')
    </form>

    <form action="{{ route('checkout.place-order') }}" method="POST" class="row g-4 align-items-start">
        @csrf
        <input type="hidden" name="address_mode" id="address_mode" value="{{ $addressMode }}">
        <input type="hidden" name="selected_address_id" id="selected_address_id" value="{{ $selectedAddressId }}">
        <div class="col-lg-7">
            <div class="soft-card p-4 p-lg-4 mb-4">
                <div class="checkout-address-heading">
                    <div>
                        <span class="section-kicker">{{ $tCheckout('customer_information') }}</span>
                        @auth
                            <h2 class="h4 mb-0">{{ $tCheckout('saved_customer_information') }}</h2>
                        @endauth
                    </div>
                    @auth
                        <div class="checkout-address-actions">
                            <button type="button" class="btn btn-outline-dark rounded-pill btn-sm" data-customer-action="edit">
                                {{ $tCheckout('edit_customer_info') }}
                            </button>
                            <button type="button" class="btn btn-brand rounded-pill btn-sm" data-customer-action="save">
                                {{ $tCheckout('save_customer_info') }}
                            </button>
                        </div>
                    @endauth
                </div>
                @auth
                    <div class="checkout-customer-saved mt-3" data-customer-summary>
                        <span><strong>Name:</strong> <b data-customer-summary-name>{{ $customerInfo['name'] ?: 'Not added yet' }}</b></span>
                        <span><strong>Email:</strong> {{ $customerInfo['email'] }}</span>
                        <span><strong>Phone:</strong> <b data-customer-summary-phone>{{ $customerInfo['phone'] ?: 'Not added yet' }}</b></span>
                    </div>
                    <p class="meta-note small mt-2 mb-0" data-customer-save-status></p>
                @endauth
                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label" for="customer_name">{{ $tCheckout('name') }}</label>
                        <input id="customer_name" name="customer_name" class="form-control @error('customer_name') is-invalid @enderror" value="{{ old('customer_name', $customerInfo['name']) }}" required>
                        @error('customer_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="customer_email">{{ $tCheckout('email') }}</label>
                        <input id="customer_email" name="customer_email" type="email" class="form-control @error('customer_email') is-invalid @enderror" value="{{ old('customer_email', $customerInfo['email']) }}" @auth readonly @endauth required>
                        @error('customer_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="customer_phone">{{ $tCheckout('phone') }}</label>
                        <input id="customer_phone" name="customer_phone" class="form-control @error('customer_phone') is-invalid @enderror" value="{{ old('customer_phone', $customerInfo['phone']) }}" required>
                        @error('customer_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="notes">{{ $tCheckout('notes') }}</label>
                        <input id="notes" name="notes" class="form-control @error('notes') is-invalid @enderror" value="{{ old('notes') }}" placeholder="{{ __('storefront.checkout.optional_delivery_notes') }}">
                        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="soft-card p-4 p-lg-4">
                <div class="checkout-address-heading">
                    <div>
                        <span class="section-kicker">{{ $tCheckout('shipping_address') }}</span>
                        <h2 class="h4 mb-0">{{ $tCheckout('delivery_details') }}</h2>
                    </div>
                    @auth
                        <span class="checkout-address-mode" data-address-mode-label>
                            {{ $addressMode === 'new' ? $tCheckout('new_address') : ($addressMode === 'update' ? $tCheckout('updating_saved_address') : $tCheckout('saved_delivery_address')) }}
                        </span>
                    @endauth
                </div>

                @auth
                    <div class="checkout-saved-address-panel mt-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <strong>{{ $tCheckout('saved_delivery_address_heading') }}</strong>
                                <p class="meta-note small mb-0">{{ $tCheckout('choose_saved_address') }}</p>
                            </div>
                            <div class="checkout-address-actions">
                                <button type="button" class="btn btn-outline-dark rounded-pill btn-sm" data-address-action="update" @disabled(! $selectedAddress)>
                                    {{ $tCheckout('update_address') }}
                                </button>
                                <button type="button" class="btn btn-outline-dark rounded-pill btn-sm" data-address-action="new">
                                    {{ $tCheckout('add_new_address') }}
                                </button>
                            </div>
                        </div>

                        @if ($savedAddresses->isNotEmpty())
                            <div class="checkout-address-card-grid" data-address-card-grid>
                                @foreach ($savedAddresses as $address)
                                    <button
                                        type="button"
                                        class="checkout-address-card {{ (int) $selectedAddressId === (int) $address->id && $addressMode !== 'new' ? 'is-active' : '' }}"
                                        data-address-card
                                        data-address-id="{{ $address->id }}"
                                    >
                                        <span class="checkout-address-card-topline">
                                            <strong>{{ $address->full_name }}</strong>
                                            @if ($address->is_default)
                                                <span>{{ $tCheckout('default') }}</span>
                                            @endif
                                        </span>
                                        <span>{{ $address->address_line_1 }}</span>
                                        @if ($address->address_line_2)
                                            <span>{{ $address->address_line_2 }}</span>
                                        @endif
                                        <span>{{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}</span>
                                        <span>{{ $address->country }} · {{ $address->phone }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <p class="meta-note mb-0">{{ $tCheckout('no_saved_addresses') }}</p>
                        @endif
                    </div>
                @endauth

                <div class="row g-3 mt-1">
                    <div class="col-12">
                        <label class="form-label" for="address_line_1">{{ $tCheckout('address') }}</label>
                        <input id="address_line_1" name="address_line_1" class="form-control @error('address_line_1') is-invalid @enderror" value="{{ $addressField('address_line_1') }}" required>
                        @error('address_line_1') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address_line_2">{{ $tCheckout('address_line_2') }}</label>
                        <input id="address_line_2" name="address_line_2" class="form-control @error('address_line_2') is-invalid @enderror" value="{{ $addressField('address_line_2') }}">
                        @error('address_line_2') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="city">{{ $tCheckout('city') }}</label>
                        <input id="city" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ $addressField('city') }}" required>
                        @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="state">{{ $tCheckout('state') }}</label>
                        <input id="state" name="state" class="form-control @error('state') is-invalid @enderror" value="{{ $addressField('state') }}" required>
                        @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="country">{{ $tCheckout('country') }}</label>
                        <input id="country" name="country" class="form-control @error('country') is-invalid @enderror" value="{{ $addressField('country', 'India') }}" required>
                        @error('country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="postal_code">{{ $tCheckout('pincode') }}</label>
                        <input id="postal_code" name="postal_code" class="form-control @error('postal_code') is-invalid @enderror" value="{{ $addressField('postal_code') }}" required>
                        @error('postal_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @auth
                        <div class="col-12">
                            <label class="checkout-default-toggle">
                                <input type="checkbox" name="set_as_default" value="1" @checked(old('set_as_default', ! $selectedAddress))>
                                <span>{{ $tCheckout('set_as_default_address') }}</span>
                            </label>
                        </div>
                    @endauth
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <aside class="soft-card cart-summary-card p-4 p-lg-4">
                <span class="section-kicker">{{ $tCheckout('order_summary') }}</span>
                <h2 class="h3 mb-3">{{ $tCheckout('your_items') }}</h2>

                <div class="d-grid gap-3 mb-4">
                    @foreach ($items as $item)
                        <div class="d-flex gap-3">
                            <img src="{{ $item['main_image'] }}" alt="{{ $item['name'] }}" class="checkout-summary-image" onerror="this.hidden=true;">
                            <div class="flex-grow-1">
                                <strong class="d-block">{{ $item['name'] }}</strong>
                                <div class="meta-note small">
                                    @if (! empty($item['color_name'])) {{ __('storefront.product.color') }}: {{ $item['color_name'] }} @endif
                                    @if (! empty($item['size_label'])) · {{ __('storefront.product.size') }}: {{ $item['size_label'] }} @endif
                                </div>
                                <div class="d-flex justify-content-between gap-2 mt-1">
                                    <span class="meta-note">{{ $tCheckout('qty') }} {{ $item['quantity'] }}</span>
                                    <strong>₹{{ number_format((float) $item['line_total'], 0) }}</strong>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="cart-summary-row">
                    <span>{{ $tCheckout('subtotal') }}</span>
                    <strong>₹{{ number_format($subtotal, 0) }}</strong>
                </div>
                <div class="checkout-coupon-box my-3" data-checkout-coupons>
                    <label class="form-label" for="checkout-coupon-code">Coupon code</label>
                    <div class="checkout-coupon-row">
                        <input
                            id="checkout-coupon-code"
                            class="form-control @error('coupon_code') is-invalid @enderror"
                            value="{{ old('coupon_code', $couponQuote['code'] ?? $suggestedCouponCode ?? '') }}"
                            placeholder="SUMMER20"
                            data-checkout-coupon-input
                        >
                        <button type="button" class="btn btn-outline-dark rounded-pill" data-checkout-coupon-apply>Apply</button>
                    </div>
                    @error('coupon_code') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    @if (! empty($couponQuote['code']) && ! $couponQuote['error'])
                        <div class="checkout-coupon-applied">
                            <span>{{ $couponQuote['code'] }} applied</span>
                            <button type="button" data-checkout-coupon-remove>Remove</button>
                        </div>
                    @elseif ($suggestedCouponCode)
                        <p class="meta-note small mb-0 mt-2">{{ $suggestedCouponCode }} is ready to apply.</p>
                    @endif

                    @if (! empty($couponOptions['best']))
                        @php($bestCoupon = $couponOptions['best']['coupon'])
                        <div class="checkout-best-coupon mt-3">
                            <div>
                                <span>Available Coupon</span>
                                <strong>{{ $bestCoupon->normalizedCode() }} — {{ $bestCoupon->discount_text }}</strong>
                            </div>
                            <button type="button" data-checkout-coupon-code="{{ $bestCoupon->normalizedCode() }}">Apply</button>
                        </div>
                    @endif

                    @if (($couponOptions['available'] ?? collect())->isNotEmpty() || ($couponOptions['near_misses'] ?? collect())->isNotEmpty())
                        <details class="checkout-coupon-list mt-3">
                            <summary>View all coupons</summary>
                            <div class="checkout-coupon-list-body">
                                @foreach ($couponOptions['available'] as $option)
                                    @php($availableCoupon = $option['coupon'])
                                    <article class="checkout-coupon-card">
                                        <div>
                                            <strong>{{ $availableCoupon->normalizedCode() }}</strong>
                                            <span>{{ $availableCoupon->discount_text }}</span>
                                            <small>
                                                @if ($availableCoupon->minimum_order_amount)
                                                    Min ₹{{ number_format((float) $availableCoupon->minimum_order_amount, 0) }}
                                                @else
                                                    No minimum
                                                @endif
                                                @if ($availableCoupon->end_date)
                                                    · Expires {{ $availableCoupon->end_date->format('M d, Y') }}
                                                @endif
                                            </small>
                                        </div>
                                        <button type="button" data-checkout-coupon-code="{{ $availableCoupon->normalizedCode() }}">Apply</button>
                                    </article>
                                @endforeach

                                @foreach ($couponOptions['near_misses'] as $nearMiss)
                                    @php($lockedCoupon = $nearMiss['coupon'])
                                    <article class="checkout-coupon-card is-locked">
                                        <div>
                                            <strong>{{ $lockedCoupon->normalizedCode() }}</strong>
                                            <span>{{ $lockedCoupon->discount_text }}</span>
                                            <small>Add ₹{{ number_format((float) $nearMiss['missing_amount'], 0) }} more to use this coupon.</small>
                                        </div>
                                        <button type="button" disabled>Apply</button>
                                    </article>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </div>
                <div class="cart-summary-row">
                    <span>{{ $tCheckout('discount') }}</span>
                    <strong>-₹{{ number_format($discountAmount, 0) }}</strong>
                </div>
                <div class="cart-summary-row">
                    <span>{{ $tCheckout('shipping') }}</span>
                    <strong>₹{{ number_format($shippingAmount, 0) }}</strong>
                </div>
                <div class="cart-summary-divider my-4"></div>
                <div class="cart-summary-row">
                    <span>{{ $tCheckout('total') }}</span>
                    <strong>₹{{ number_format($total, 0) }}</strong>
                </div>

                <div class="cart-summary-divider my-4"></div>
                <div class="checkout-payment-methods">
                    <span class="section-kicker">Payment method</span>
                    @error('payment_method') <div class="alert alert-danger mt-2">{{ $message }}</div> @enderror
                    <div class="d-grid gap-2 mt-3">
                        @forelse ($paymentMethods as $method)
                            <label class="checkout-payment-option">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="{{ $method['provider'] }}"
                                    @checked(old('payment_method', $paymentMethods->firstWhere('is_default', true)['provider'] ?? $paymentMethods->first()['provider'] ?? 'cod') === $method['provider'])
                                    required
                                >
                                <span>
                                    <strong>{{ $method['label'] }}</strong>
                                    <small>{{ $method['provider'] === 'cod' ? 'Pay when your order is delivered.' : 'Secure online payment.' }}</small>
                                </span>
                            </label>
                        @empty
                            <div class="alert alert-warning mb-0">No payment method is currently available. Please contact support.</div>
                        @endforelse
                    </div>
                </div>

                <button type="submit" class="btn btn-brand btn-lg w-100 mt-4">{{ $tCheckout('place_order') }}</button>
                <p class="small text-secondary mt-3 mb-0">Online gateways appear here only when enabled and fully configured by admin.</p>
            </aside>
        </div>
    </form>
</section>

@auth
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const addresses = @json($savedAddressPayload);
            const addressById = new Map(addresses.map((address) => [String(address.id), address]));
            const modeInput = document.querySelector('#address_mode');
            const selectedInput = document.querySelector('#selected_address_id');
            const modeLabel = document.querySelector('[data-address-mode-label]');
            const updateButton = document.querySelector('[data-address-action="update"]');
            const cards = Array.from(document.querySelectorAll('[data-address-card]'));
            const fields = {
                customer_name: document.querySelector('#customer_name'),
                customer_phone: document.querySelector('#customer_phone'),
                address_line_1: document.querySelector('#address_line_1'),
                address_line_2: document.querySelector('#address_line_2'),
                city: document.querySelector('#city'),
                state: document.querySelector('#state'),
                country: document.querySelector('#country'),
                postal_code: document.querySelector('#postal_code'),
            };
            const saveStatus = document.querySelector('[data-customer-save-status]');
            const summaryName = document.querySelector('[data-customer-summary-name]');
            const summaryPhone = document.querySelector('[data-customer-summary-phone]');

            const setModeLabel = (mode) => {
                if (! modeLabel) return;
                modeLabel.textContent = mode === 'new'
                    ? 'New address'
                    : mode === 'update'
                        ? 'Updating saved address'
                        : 'Saved delivery address';
            };

            const setActiveCard = (id) => {
                cards.forEach((card) => {
                    card.classList.toggle('is-active', card.dataset.addressId === String(id));
                });
            };

            const fillAddress = (address) => {
                if (! address) return;
                Object.entries(fields).forEach(([key, field]) => {
                    if (['customer_name', 'customer_phone'].includes(key)) return;
                    if (field) field.value = address[key] || '';
                });
            };

            const clearAddress = () => {
                Object.entries(fields).forEach(([key, field]) => {
                    if (! field) return;
                    if (['customer_name', 'customer_phone'].includes(key)) return;
                    field.value = key === 'country' ? 'India' : '';
                });
            };

            cards.forEach((card) => {
                card.addEventListener('click', () => {
                    const id = card.dataset.addressId;
                    const address = addressById.get(String(id));

                    selectedInput.value = id;
                    modeInput.value = 'selected';
                    fillAddress(address);
                    setActiveCard(id);
                    setModeLabel('selected');

                    if (updateButton) updateButton.disabled = false;
                });
            });

            updateButton?.addEventListener('click', () => {
                if (! selectedInput.value) return;
                modeInput.value = 'update';
                setModeLabel('update');
            });

            document.querySelector('[data-address-action="new"]')?.addEventListener('click', () => {
                selectedInput.value = '';
                modeInput.value = 'new';
                clearAddress();
                setActiveCard(null);
                setModeLabel('new');

                if (updateButton) updateButton.disabled = true;
            });

            document.querySelector('[data-customer-action="edit"]')?.addEventListener('click', () => {
                fields.customer_name?.focus();
            });

            document.querySelector('[data-customer-action="save"]')?.addEventListener('click', async () => {
                if (! fields.customer_name?.value.trim() || ! fields.customer_phone?.value.trim()) {
                    if (saveStatus) {
                        saveStatus.textContent = 'Please enter name and phone before saving.';
                        saveStatus.classList.add('text-danger');
                    }
                    return;
                }

                if (saveStatus) {
                    saveStatus.textContent = 'Saving customer information...';
                    saveStatus.classList.remove('text-danger', 'text-success');
                }

                try {
                    const response = await fetch('{{ route('checkout.customer-info.update') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: JSON.stringify({
                            customer_name: fields.customer_name.value,
                            customer_phone: fields.customer_phone.value,
                        }),
                    });
                    const payload = await response.json();

                    if (! response.ok) {
                        const messages = payload.errors
                            ? Object.values(payload.errors).flat().join(' ')
                            : 'Could not save customer information.';
                        throw new Error(messages);
                    }

                    if (summaryName) summaryName.textContent = payload.customer?.name || fields.customer_name.value;
                    if (summaryPhone) summaryPhone.textContent = payload.customer?.phone || fields.customer_phone.value;

                    if (saveStatus) {
                        saveStatus.textContent = payload.message || 'Customer information saved.';
                        saveStatus.classList.remove('text-danger');
                        saveStatus.classList.add('text-success');
                    }
                } catch (error) {
                    if (saveStatus) {
                        saveStatus.textContent = error.message || 'Could not save customer information.';
                        saveStatus.classList.remove('text-success');
                        saveStatus.classList.add('text-danger');
                    }
                }
            });
        });
    </script>
@endauth
@endsection

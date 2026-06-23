@extends('layouts.app')

@section('page_title', 'Delivery Addresses | Aaranya Fashion')
@section('meta_description', 'Manage saved delivery addresses for Aaranya checkout.')

@section('content')
<section class="container py-5 account-address-page">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">Account</span>
            <h1 class="section-title mb-0">Delivery addresses</h1>
            <p class="meta-note mb-0 mt-2">Choose where future orders should be delivered.</p>
        </div>
        <a href="{{ route('checkout.show') }}" class="btn btn-outline-dark rounded-pill px-4">Back to checkout</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <article class="soft-card p-4 p-lg-5 h-100">
                <span class="section-kicker">Current location</span>
                @if ($defaultAddress)
                    <h2 class="h3 mt-2 mb-3">{{ $defaultAddress->city }} {{ $defaultAddress->postal_code }}</h2>
                    <p class="mb-1 fw-semibold">{{ $defaultAddress->full_name }}</p>
                    <p class="meta-note mb-0">
                        {{ $defaultAddress->address_line_1 }}
                        @if ($defaultAddress->address_line_2)
                            , {{ $defaultAddress->address_line_2 }}
                        @endif
                        <br>
                        {{ $defaultAddress->city }}, {{ $defaultAddress->state }} {{ $defaultAddress->postal_code }}<br>
                        {{ $defaultAddress->country }} · {{ $defaultAddress->phone }}
                    </p>
                @else
                    <h2 class="h3 mt-2 mb-3">Add address</h2>
                    <p class="meta-note mb-0">Save a delivery address once and checkout will reuse it automatically.</p>
                @endif
            </article>
        </div>

        <div class="col-lg-7">
            <article class="soft-card p-4 p-lg-5">
                <span class="section-kicker">Add new address</span>
                <form action="{{ route('account.addresses.store') }}" method="POST" class="row g-3 mt-1">
                    @csrf
                    @include('account.partials.address-fields', ['address' => null, 'defaultChecked' => ! $defaultAddress])
                    <div class="col-12">
                        <button type="submit" class="btn btn-brand rounded-pill px-4">Save new address</button>
                    </div>
                </form>
            </article>
        </div>
    </div>

    @if ($addresses->isNotEmpty())
        <div class="mt-4">
            <span class="section-kicker">Saved delivery addresses</span>
            <div class="account-address-grid mt-3">
                @foreach ($addresses as $address)
                    <article class="soft-card p-4 account-address-card">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="h4 mb-1">{{ $address->city }} {{ $address->postal_code }}</h2>
                                <p class="meta-note mb-0">{{ $address->full_name }} · {{ $address->phone }}</p>
                            </div>
                            @if ($address->is_default)
                                <span class="checkout-address-mode">Default</span>
                            @endif
                        </div>

                        <form action="{{ route('account.addresses.update', $address) }}" method="POST" class="row g-3">
                            @csrf
                            @method('PUT')
                            @include('account.partials.address-fields', ['address' => $address, 'defaultChecked' => $address->is_default])
                            <div class="col-12">
                                <button type="submit" class="btn btn-outline-dark rounded-pill px-4">Update address</button>
                            </div>
                        </form>
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endsection

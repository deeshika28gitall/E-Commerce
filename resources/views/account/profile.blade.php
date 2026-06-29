@extends('layouts.account')

@php
    $accountProfileCms = \App\Support\PageCms::section('account', 'profile');
@endphp

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', ($accountProfileCms['meta_title'] ?? 'My Profile') . ' | Aaranya Fashion')
@section('meta_description', $accountProfileCms['meta_description'] ?? 'Manage your Aaranya profile details.')

@section('account_title')
    <span data-cms-path="account.profile.title">{{ $accountProfileCms['title'] ?? 'My Profile' }}</span>
@endsection
@section('account_description', 'Manage your personal details and account shortcuts.')

@section('account_content')
<section class="account-card account-profile-card">
    <div class="account-profile-summary">
        <span class="account-avatar account-avatar-lg">{{ strtoupper(mb_substr(auth()->user()->display_name, 0, 1)) }}</span>
        <div>
            <span class="section-kicker">Profile Summary</span>
            <h2>{{ auth()->user()->display_name }}</h2>
            <p class="meta-note mb-0">{{ auth()->user()->email }}</p>
        </div>
        <span class="account-status-badge status-paid">Active</span>
    </div>

    <div class="account-info-grid">
        <div>
            <span>Name</span>
            <strong>{{ auth()->user()->display_name }}</strong>
        </div>
        <div>
            <span>Email</span>
            <strong>{{ auth()->user()->email }}</strong>
        </div>
        <div>
            <span>Mobile</span>
            <strong>{{ auth()->user()->mobile ?? 'Not added yet' }}</strong>
        </div>
        <div>
            <span>Account Status</span>
            <strong>Signed in</strong>
        </div>
    </div>

    <div class="account-quick-actions account-profile-links">
        <a href="{{ route('account.orders') }}">View Orders</a>
        <a href="{{ route('account.addresses') }}">Manage Addresses</a>
        <a href="{{ route('account.wishlist') }}">View Wishlist</a>
        <a href="{{ route('account.payments.index') }}">Payment History</a>
    </div>
</section>
@endsection

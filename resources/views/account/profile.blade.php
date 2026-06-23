<div>
    <!-- Breathing in, I calm body and mind. Breathing out, I smile. - Thich Nhat Hanh -->
</div>
@extends('layouts.app')

@php
    $accountProfileCms = \App\Support\PageCms::section('account', 'profile');
@endphp

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', ($accountProfileCms['meta_title'] ?? 'My Profile') . ' | Aaranya Fashion')
@section('meta_description', $accountProfileCms['meta_description'] ?? 'Manage your Aaranya profile details.')

@section('content')
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="soft-card p-4 p-lg-5">
                <span class="section-kicker">Account</span>
                <h1 class="section-title mb-3" data-cms-path="account.profile.title">{{ $accountProfileCms['title'] ?? 'My Profile' }}</h1>
                <p class="meta-note mb-4" data-cms-path="account.profile.short_description">{{ $accountProfileCms['short_description'] ?? 'This is the account area for signed-in customers. Profile editing can be added in a later phase.' }}</p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="why-card h-100">
                            <p class="small text-uppercase text-muted mb-1">Name</p>
                            <p class="mb-0 fw-semibold">{{ auth()->user()->display_name }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="why-card h-100">
                            <p class="small text-uppercase text-muted mb-1">Email</p>
                            <p class="mb-0 fw-semibold">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="why-card h-100">
                            <p class="small text-uppercase text-muted mb-1">Mobile</p>
                            <p class="mb-0 fw-semibold">{{ auth()->user()->mobile ?? 'Not added yet' }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="why-card h-100">
                            <p class="small text-uppercase text-muted mb-1">Status</p>
                            <p class="mb-0 fw-semibold">Signed in</p>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-brand" href="{{ route('account.wishlist') }}">View wishlist</a>
                    <a class="btn btn-outline-dark rounded-pill" href="{{ route('account.orders') }}">View orders</a>
                </div>
                <p class="meta-note mt-4 mb-0" data-cms-path="account.help.short_description">{{ \App\Support\PageCms::section('account', 'help')['short_description'] ?? 'Need help with your account? Reach out to support for guidance.' }}</p>
            </div>
        </div>
    </div>
</section>
@endsection

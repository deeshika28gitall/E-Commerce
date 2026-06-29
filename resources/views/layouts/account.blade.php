@php
    $accountUser = auth()->user();
    $accountCompany = $company ?? null;
    $accountBrandName = $accountCompany->company_name ?? config('app.name', 'Aaranya');
    $accountBrandTagline = $accountCompany->brand_tagline ?? 'Premium Indian Fashion';
    $accountBrandInitial = strtoupper(substr($accountBrandName, 0, 1));
    $accountNavItems = [
        ['label' => 'Dashboard', 'route' => 'account.dashboard', 'matches' => ['account.dashboard']],
        ['label' => 'My Profile', 'route' => 'account.profile', 'matches' => ['account.profile']],
        ['label' => 'My Orders', 'route' => 'account.orders', 'matches' => ['account.orders', 'account.orders.*']],
        ['label' => 'Delivery Addresses', 'route' => 'account.addresses', 'matches' => ['account.addresses']],
        ['label' => 'Wishlist', 'route' => 'account.wishlist', 'matches' => ['account.wishlist', 'wishlist.index']],
        ['label' => 'Returns / Exchanges', 'route' => 'account.returns.index', 'matches' => ['account.returns.*']],
        ['label' => 'Track Order', 'route' => 'account.track-order', 'matches' => ['account.track-order']],
        ['label' => 'Payment History', 'route' => 'account.payments.index', 'matches' => ['account.payments.*']],
    ];
@endphp

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trim($__env->yieldContent('page_title', 'My Account | ' . $accountBrandName)) }}</title>
    <meta name="description" content="{{ trim($__env->yieldContent('meta_description', 'Manage your Aaranya customer account, orders, wishlist, addresses, returns, and payments.')) }}">
    <meta name="robots" content="{{ trim($__env->yieldContent('meta_robots', 'noindex,nofollow')) }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $accountBrandName }}">
    <meta property="og:title" content="{{ trim($__env->yieldContent('og_title', 'My Account | ' . $accountBrandName)) }}">
    <meta property="og:description" content="{{ trim($__env->yieldContent('og_description', 'Manage your customer account.')) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @include('partials.favicon')
    @stack('meta')
    <script>
        window.AaranyaRoutes = {
            cartStore: @json(route('cart.store')),
            cartBuyNow: @json(route('cart.buy-now')),
        };
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="account-dashboard-body"
    data-cms-page-key="@yield('cms_page_key')"
    data-cms-page-updated-at="@yield('cms_page_updated_at')"
    data-user-authenticated="1"
>
    <input class="account-sidebar-toggle-input" type="checkbox" id="accountSidebarToggle" aria-hidden="true">

    <div class="account-dashboard-shell">
        <aside class="account-dashboard-sidebar">
            <div class="account-dashboard-brand">
                @if ($accountCompany?->logoUrl())
                    <img class="account-dashboard-logo" src="{{ $accountCompany->logoUrl() }}" alt="{{ $accountBrandName }} logo">
                @else
                    <span class="account-avatar">{{ $accountBrandInitial }}</span>
                @endif
                <div>
                    <strong>{{ $accountBrandName }}</strong>
                    <small>Customer Dashboard</small>
                </div>
            </div>

            <nav class="account-nav" aria-label="My Account">
                <a class="account-nav-link account-back-store-link" href="{{ route('home') }}">Back to Store</a>
                @foreach ($accountNavItems as $item)
                    <a
                        class="account-nav-link {{ request()->routeIs(...$item['matches']) ? 'is-active' : '' }}"
                        href="{{ route($item['route']) }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="account-nav-link account-logout-link" type="submit">Logout</button>
                </form>
            </nav>
        </aside>

        <label class="account-sidebar-backdrop" for="accountSidebarToggle" aria-label="Close account menu"></label>

        <div class="account-dashboard-panel">
            <header class="account-dashboard-topbar">
                <div class="account-dashboard-topbar-left">
                    <label class="account-sidebar-toggle-button" for="accountSidebarToggle" aria-label="Open account menu">
                        <span></span>
                        <span></span>
                        <span></span>
                    </label>
                    <div>
                        <span class="section-kicker">@yield('account_kicker', 'My Account')</span>
                        <h1 class="account-dashboard-title">@yield('account_title')</h1>
                    </div>
                </div>
            </header>

            <main class="account-dashboard-main">
                @if (session('cart_success') || session('cart_warning') || session('cart_error'))
                    <div class="account-dashboard-alerts">
                        @if (session('cart_success'))
                            <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-0" role="alert" data-cart-success-alert>
                                {{ session('cart_success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        @if (session('cart_warning'))
                            <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm mb-0" role="alert">
                                {{ session('cart_warning') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        @if (session('cart_error'))
                            <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-0" role="alert">
                                {{ session('cart_error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif
                    </div>
                @endif

                <section class="account-page-heading">
                    <div>
                        @hasSection('account_description')
                            <p class="meta-note mb-0">@yield('account_description')</p>
                        @else
                            <p class="meta-note mb-0">{{ $accountBrandTagline }}</p>
                        @endif
                    </div>
                    @hasSection('account_actions')
                        <div class="account-heading-actions">
                            @yield('account_actions')
                        </div>
                    @endif
                </section>

                @yield('account_content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trim($__env->yieldContent('page_title', 'Admin')) }} | Aaranya Admin</title>
    @include('partials.favicon')
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div class="admin-sidebar-top">
                <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                    <span class="admin-brand-mark">A</span>
                    <span>
                        <strong>Aaranya</strong>
                        <small>Admin panel</small>
                    </span>
                </a>

                <nav class="admin-nav" aria-label="Admin navigation" id="adminNav">
                    <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">Users</a>
                    <a class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">Categories</a>
                    <a class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">Products</a>
                    <a class="{{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}" href="{{ route('admin.inventory.index') }}">Inventory</a>
                    <a class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">Orders</a>
                    <a class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">Payments</a>
                    <a class="{{ request()->routeIs('admin.cancellations.*') ? 'active' : '' }}" href="{{ route('admin.cancellations.index') }}">Cancellation Requests</a>
                    <a class="{{ request()->routeIs('admin.returns.*') ? 'active' : '' }}" href="{{ route('admin.returns.index') }}">Returns / Exchanges</a>
                    <div class="admin-nav-group {{ request()->routeIs('admin.settings.*') ? 'is-open' : '' }}">
                        <button class="admin-nav-toggle {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#adminSettingsMenu" aria-expanded="{{ request()->routeIs('admin.settings.*') ? 'true' : 'false' }}" aria-controls="adminSettingsMenu">
                            <span>Settings</span>
                            <span class="admin-nav-toggle-icon">▾</span>
                        </button>
                        <div class="collapse {{ request()->routeIs('admin.settings.*') ? 'show' : '' }}" id="adminSettingsMenu" data-bs-parent="#adminNav">
                            <div class="admin-nav-submenu">
                                <a class="{{ request()->routeIs('admin.settings.company.*') ? 'active' : '' }}" href="{{ route('admin.settings.company.edit') }}">Company Information</a>
                                <a class="{{ request()->routeIs('admin.settings.navbar.*') ? 'active' : '' }}" href="{{ route('admin.settings.navbar.edit') }}">Navbar Settings</a>
                                <a class="{{ request()->routeIs('admin.settings.language.*') ? 'active' : '' }}" href="{{ route('admin.settings.language.edit') }}">Language Settings</a>
                                <a class="{{ request()->routeIs('admin.settings.payment.*') ? 'active' : '' }}" href="{{ route('admin.settings.payment.edit') }}">Payment Settings</a>
                                <a class="{{ request()->routeIs('admin.settings.smtp.*') ? 'active' : '' }}" href="{{ route('admin.settings.smtp.edit') }}">SMTP Settings</a>
                                <a class="{{ request()->routeIs('admin.settings.shipping.*') ? 'active' : '' }}" href="{{ route('admin.settings.shipping.edit') }}">Shipping Settings</a>
                            </div>
                        </div>
                    </div>
                    <a class="{{ request()->routeIs('admin.coupon-offers.*') ? 'active' : '' }}" href="{{ route('admin.coupon-offers.index') }}">Offers / Coupons</a>
                    <a class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}" href="{{ route('admin.reviews.index') }}">Reviews</a>
                    <a class="{{ request()->routeIs('admin.contact-enquiries.*') ? 'active' : '' }}" href="{{ route('admin.contact-enquiries.index') }}">Contact Enquiries</a>
                    <div class="admin-nav-group {{ request()->routeIs('admin.newsletter-subscribers.*', 'admin.newsletter-campaigns.*') ? 'is-open' : '' }}">
                        <button class="admin-nav-toggle {{ request()->routeIs('admin.newsletter-subscribers.*', 'admin.newsletter-campaigns.*') ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#adminMarketingMenu" aria-expanded="{{ request()->routeIs('admin.newsletter-subscribers.*', 'admin.newsletter-campaigns.*') ? 'true' : 'false' }}" aria-controls="adminMarketingMenu">
                            <span>Marketing</span>
                            <span class="admin-nav-toggle-icon">▾</span>
                        </button>
                        <div class="collapse {{ request()->routeIs('admin.newsletter-subscribers.*', 'admin.newsletter-campaigns.*') ? 'show' : '' }}" id="adminMarketingMenu" data-bs-parent="#adminNav">
                            <div class="admin-nav-submenu">
                                <a class="{{ request()->routeIs('admin.newsletter-subscribers.*') ? 'active' : '' }}" href="{{ route('admin.newsletter-subscribers.index') }}">Newsletter Subscribers</a>
                                <a class="{{ request()->routeIs('admin.newsletter-campaigns.*') ? 'active' : '' }}" href="{{ route('admin.newsletter-campaigns.index') }}">Newsletter Campaigns</a>
                            </div>
                        </div>
                    </div>
                    <div class="admin-nav-group {{ request()->routeIs('admin.pages.*') ? 'is-open' : '' }}">
                        <button class="admin-nav-toggle {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#adminPagesMenu" aria-expanded="{{ request()->routeIs('admin.pages.*') ? 'true' : 'false' }}" aria-controls="adminPagesMenu">
                            <span>Pages</span>
                            <span class="admin-nav-toggle-icon">▾</span>
                        </button>
                        <div class="collapse {{ request()->routeIs('admin.pages.*') ? 'show' : '' }}" id="adminPagesMenu" data-bs-parent="#adminNav">
                            <div class="admin-nav-submenu">
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'homepage' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'homepage') }}">Homepage CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'women' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'women') }}">Women Page CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'men' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'men') }}">Men Page CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'new-arrivals' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'new-arrivals') }}">New Arrivals Page CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'offers' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'offers') }}">Offers Page CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'search' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'search') }}">Search Page CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'product-detail' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'product-detail') }}">Product Detail Page CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'account' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'account') }}">Account Page CMS</a>
                                <a class="{{ request()->routeIs('admin.pages.show') && request()->route('pageKey') === 'footer' ? 'active' : '' }}" href="{{ route('admin.pages.show', 'footer') }}">Footer CMS</a>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="admin-sidebar-bottom">
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button class="admin-sidebar-logout" type="submit" aria-label="Logout">
                        <svg class="admin-sidebar-logout-icon" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                            <path fill="currentColor" d="M6.5 3.5a.5.5 0 0 1 .5-.5h3a1 1 0 0 1 1 1v1a.5.5 0 0 1-1 0V4h-3v8h3v-1.5a.5.5 0 0 1 1 0V12a1 1 0 0 1-1 1h-3a.5.5 0 0 1-.5-.5z"/>
                            <path fill="currentColor" d="M11.854 8.354a.5.5 0 0 0 0-.708l-2-2a.5.5 0 1 0-.708.708L10.293 7.5H3.5a.5.5 0 0 0 0 1h6.793L9.146 9.854a.5.5 0 1 0 .708.708z"/>
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div>
                    <p class="admin-kicker mb-1">Foundation</p>
                    <h1>@yield('heading', 'Admin')</h1>
                </div>
                <div class="admin-topbar-actions">
                    @yield('topbar_actions')
                </div>
            </header>

            <main class="admin-content">
                <div class="admin-flash-region" data-admin-flash-region>
                    @if (session('admin_success'))
                        <div class="admin-success-alert" data-admin-success-alert role="status" aria-live="polite">
                            <span class="admin-success-alert-message">{{ session('admin_success') }}</span>
                            <button type="button" class="admin-success-alert-close" data-admin-success-alert-close aria-label="Dismiss success message">×</button>
                        </div>
                    @endif

                    @if (session('admin_error'))
                        <div class="admin-error-alert">
                            {{ session('admin_error') }}
                        </div>
                    @endif

                    @if (session('admin_warning'))
                        <div class="admin-warning-alert">
                            {{ session('admin_warning') }}
                        </div>
                    @endif
                </div>

                @yield('content')
            </main>
        </div>
    </div>
    @yield('scripts')
</body>
</html>

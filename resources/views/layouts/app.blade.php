<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trim($__env->yieldContent('page_title', ($company->company_name ?? config('app.name', 'Aaranya')) . ' | ' . ($company->brand_tagline ?? 'Premium Indian Fashion'))) }}</title>
    <meta name="description" content="{{ trim($__env->yieldContent('meta_description', 'Shop premium Indian fashion for men and women, from festive wear to new arrivals and best sellers.')) }}">
    <meta name="keywords" content="{{ trim($__env->yieldContent('meta_keywords', 'Indian fashion, women fashion, men fashion, ethnic wear, festive wear, premium clothing')) }}">
    <meta name="robots" content="{{ trim($__env->yieldContent('meta_robots', 'index,follow')) }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $company->company_name ?? config('app.name', 'Aaranya') }}">
    <meta property="og:title" content="{{ trim($__env->yieldContent('og_title', ($company->company_name ?? config('app.name', 'Aaranya')) . ' | ' . ($company->brand_tagline ?? 'Premium Indian Fashion'))) }}">
    <meta property="og:description" content="{{ trim($__env->yieldContent('og_description', 'Discover elevated everyday wear, festive edits, and premium fashion for every season.')) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ trim($__env->yieldContent('twitter_title', ($company->company_name ?? config('app.name', 'Aaranya')) . ' | ' . ($company->brand_tagline ?? 'Premium Indian Fashion'))) }}">
    @include('partials.favicon')
    <meta name="twitter:description" content="{{ trim($__env->yieldContent('twitter_description', 'Discover elevated everyday wear, festive edits, and premium fashion for every season.')) }}">
    @stack('meta')
    <script>
        window.AaranyaRoutes = {
            cartStore: @json(route('cart.store')),
            cartBuyNow: @json(route('cart.buy-now')),
        };
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-cms-page-key="@yield('cms_page_key')" data-cms-page-updated-at="@yield('cms_page_updated_at')" data-user-authenticated="{{ auth()->check() ? '1' : '0' }}">
    @include('partials.navbar')

    @if (session('cart_success') || session('cart_warning') || session('cart_error'))
        <div class="container pt-3">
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

    <main>
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.auth-modal')

    @stack('scripts')
</body>
</html>

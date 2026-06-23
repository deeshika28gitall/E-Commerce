@php
    $deliveryAddress = null;

    if (auth()->check()) {
        $deliveryAddress = auth()->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->first();
    }

    $deliveryPrimary = $deliveryAddress
        ? trim($deliveryAddress->city.' '.$deliveryAddress->postal_code)
        : (auth()->check() ? __('storefront.nav.add_address') : 'India');

    $languageOptions = \App\Support\LanguagePreference::options();
    $currentLanguage = \App\Support\LanguagePreference::current();
    $collectionMenus = [
        'women' => \App\Support\CollectionMenu::shell('women'),
        'men' => \App\Support\CollectionMenu::shell('men'),
    ];
@endphp

<header class="sticky-top navbar-premium">
    <div class="container py-3">
        <nav class="navbar navbar-expand-lg navbar-light px-0">
            <a class="navbar-brand d-flex align-items-center gap-3" href="{{ route('home') }}" aria-label="{{ config('app.name', 'Aaranya') }} home">
                <span class="brand-mark fw-bold">A</span>
                <span class="brand-copy">
                    <strong class="d-block fs-4 lh-1 display-font">{{ config('app.name', 'Aaranya') }}</strong>
                    <small>{{ __('storefront.nav.fashion_studio') }}</small>
                </span>
            </a>

            @guest
                <button
                    class="navbar-location"
                    type="button"
                    data-bs-toggle="modal"
                    data-bs-target="#authModal"
                    aria-label="{{ __('storefront.nav.update_location') }}"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-5.1 7-11.2A7 7 0 0 0 5 9.8C5 15.9 12 21 12 21Zm0-8.7a2.7 2.7 0 1 0 0-5.4 2.7 2.7 0 0 0 0 5.4Z" fill="currentColor"/></svg>
                    <span>
                        <small>{{ __('storefront.nav.delivering_to') }}</small>
                        <strong>{{ $deliveryPrimary }}</strong>
                        <em>{{ __('storefront.nav.update_location') }}</em>
                    </span>
                </button>
            @else
                <a class="navbar-location" href="{{ route('account.addresses') }}" aria-label="{{ __('storefront.nav.update_location') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-5.1 7-11.2A7 7 0 0 0 5 9.8C5 15.9 12 21 12 21Zm0-8.7a2.7 2.7 0 1 0 0-5.4 2.7 2.7 0 0 0 0 5.4Z" fill="currentColor"/></svg>
                    <span>
                        <small>{{ __('storefront.nav.delivering_to') }}</small>
                        <strong>{{ $deliveryPrimary }}</strong>
                        <em>{{ __('storefront.nav.update_location') }}</em>
                    </span>
                </a>
            @endguest

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="{{ __('storefront.nav.toggle_navigation') }}">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <form class="search-bar d-flex flex-grow-1 mx-lg-4 my-3 my-lg-0" role="search" action="{{ route('search.index') }}" method="GET">
                    <input class="form-control border-end-0" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('storefront.nav.search_placeholder') }}" aria-label="{{ __('storefront.nav.search_button') }}">
                    <button class="btn btn-brand px-4" type="submit">{{ __('storefront.nav.search_button') }}</button>
                </form>

                <ul class="navbar-nav align-items-lg-center ms-auto gap-lg-1">
                    @foreach ($collectionMenus as $genderKey => $menu)
                        <li class="nav-item nav-mega-item">
                            <details class="nav-mega" data-mega-menu data-mega-key="{{ $genderKey }}">
                                <summary class="nav-link nav-chip nav-mega-summary">
                                    <span>{{ $menu['label'] }}</span>
                                    <span class="nav-mega-caret" aria-hidden="true">▾</span>
                                </summary>
                                <div class="nav-mega-menu" role="menu" aria-label="{{ $menu['label'] }} mega menu">
                                    <div class="nav-mega-intro">
                                        <a class="nav-mega-landing" href="{{ $menu['landing'] }}">Shop all {{ $menu['label'] }}</a>
                                    </div>
                                    <div class="nav-mega-grid">
                                        @foreach ($menu['groups'] as $group)
                                            <section class="nav-mega-group">
                                                <h3 class="nav-mega-heading">{{ $group['heading'] }}</h3>
                                                <div class="nav-mega-links">
                                                    @foreach ($group['items'] as $item)
                                                        <a href="{{ \App\Support\CollectionMenu::url($genderKey, $item['label']) }}" class="nav-mega-link">{{ $item['label'] }}</a>
                                                    @endforeach
                                                </div>
                                            </section>
                                        @endforeach
                                    </div>
                                </div>
                            </details>
                        </li>
                    @endforeach
                    <li class="nav-item"><a class="nav-link nav-chip" href="{{ route('categories.show', 'new-arrivals') }}">{{ __('storefront.nav.new_arrivals') }}</a></li>
                    <li class="nav-item"><a class="nav-link nav-chip" href="{{ route('categories.show', 'offers') }}">{{ __('storefront.nav.offers') }}</a></li>
                    <li class="nav-item nav-language-item">
                        <div class="navbar-language" data-language-selector>
                            <a class="navbar-language-trigger" href="{{ route('language-settings.edit') }}" aria-label="{{ __('storefront.nav.change_language') }}">
                                <span class="navbar-language-flag" aria-hidden="true">🇮🇳</span>
                                <strong>{{ $currentLanguage }}</strong>
                                <span class="navbar-language-caret" aria-hidden="true">▾</span>
                            </a>
                            <div class="navbar-language-menu" role="menu" aria-label="{{ __('storefront.nav.language_options') }}">
                                <p class="navbar-language-title">{{ __('storefront.nav.change_language') }}</p>
                                <form action="{{ route('language-settings.update') }}" method="POST" data-language-quick-form>
                                    @csrf
                                    <input type="hidden" name="return_url" value="{{ url()->current() }}">
                                    @foreach ($languageOptions as $code => $language)
                                        <label class="navbar-language-option">
                                            <input type="radio" name="language" value="{{ $code }}" @checked($currentLanguage === $code)>
                                            <span>{{ $language['native'] }} - {{ $code }}</span>
                                        </label>
                                    @endforeach
                                </form>
                                <a class="navbar-language-settings-link" href="{{ route('language-settings.edit') }}">{{ __('storefront.nav.language_settings') }}</a>
                            </div>
                        </div>
                    </li>
                    @guest
                        <li class="nav-item ms-lg-1">
                            <button class="btn nav-action-chip" type="button" data-bs-toggle="modal" data-bs-target="#authModal">
                                {{ __('storefront.nav.account') }}
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="btn nav-action-chip" type="button" data-bs-toggle="modal" data-bs-target="#authModal">
                                {{ __('storefront.nav.orders') }}
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="btn wishlist-icon-button" type="button" data-bs-toggle="modal" data-bs-target="#authModal" aria-label="Wishlist" title="Wishlist">
                                <svg class="wishlist-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M12 20.5S4.2 16 2.4 10.2C1.2 6.4 3.5 3.5 6.8 3.5c2 0 3.5 1 4.4 2.4.9-1.4 2.4-2.4 4.4-2.4 3.3 0 5.6 2.9 4.4 6.7C18.2 16 12 20.5 12 20.5Z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>
                                </svg>
                                <span class="wishlist-tooltip">Wishlist</span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <a class="btn cart-icon-button" href="{{ route('cart.index') }}" aria-label="{{ __('storefront.nav.open_cart', ['count' => $cartCount ?? 0]) }}">
                                <svg class="cart-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M3 4h2.4l2.1 10.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 1.9-1.4l1.4-5.1H7.1" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>
                                    <circle cx="10" cy="20" r="1.4" fill="#fff"/>
                                    <circle cx="18" cy="20" r="1.4" fill="#fff"/>
                                </svg>
                                <span class="cart-count-badge">{{ $cartCount ?? 0 }}</span>
                            </a>
                        </li>
                    @endguest

                    @auth
                        <li class="nav-item ms-lg-1 dropdown">
                            <button class="btn nav-action-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                {{ auth()->user()->display_name }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2">
                                <li class="px-3 py-2">
                                    <p class="small text-uppercase text-muted mb-1">{{ __('storefront.nav.signed_in_as') }}</p>
                                    <p class="mb-0 fw-semibold">{{ auth()->user()->email }}</p>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="{{ route('account.profile') }}">{{ __('storefront.nav.my_profile') }}</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="{{ route('account.addresses') }}">{{ __('storefront.nav.delivery_addresses') }}</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="{{ route('account.wishlist') }}">Wishlist</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="{{ route('account.orders') }}">{{ __('storefront.nav.my_orders') }}</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST" class="px-1">
                                        @csrf
                                        <button type="submit" class="dropdown-item rounded-3 py-2">{{ __('storefront.nav.logout') }}</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="btn nav-action-chip" href="{{ route('account.orders') }}">{{ __('storefront.nav.orders') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn wishlist-icon-button {{ ($wishlistCount ?? 0) > 0 ? 'has-items' : '' }}" href="{{ route('account.wishlist') }}" aria-label="Wishlist" title="Wishlist">
                                <svg class="wishlist-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M12 20.5S4.2 16 2.4 10.2C1.2 6.4 3.5 3.5 6.8 3.5c2 0 3.5 1 4.4 2.4.9-1.4 2.4-2.4 4.4-2.4 3.3 0 5.6 2.9 4.4 6.7C18.2 16 12 20.5 12 20.5Z" fill="{{ ($wishlistCount ?? 0) > 0 ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>
                                </svg>
                                @if (($wishlistCount ?? 0) > 0)
                                    <span class="wishlist-count-badge">{{ $wishlistCount }}</span>
                                @endif
                                <span class="wishlist-tooltip">Wishlist</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn cart-icon-button" href="{{ route('cart.index') }}" aria-label="{{ __('storefront.nav.open_cart', ['count' => $cartCount ?? 0]) }}">
                                <svg class="cart-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M3 4h2.4l2.1 10.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 1.9-1.4l1.4-5.1H7.1" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/>
                                    <circle cx="10" cy="20" r="1.4" fill="#fff"/>
                                    <circle cx="18" cy="20" r="1.4" fill="#fff"/>
                                </svg>
                                <span class="cart-count-badge">{{ $cartCount ?? 0 }}</span>
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>
        </nav>
    </div>
</header>

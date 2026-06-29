@extends('layouts.app')

@section('page_title', "We'll Be Back Soon | Aaranya")
@section('meta_description', 'Aaranya is currently undergoing maintenance.')
@section('meta_robots', 'noindex,follow')

@section('content')
@php
    $errorCompany = $company ?? app(\App\Services\CompanyProfileService::class)->current();
    $brandName = $errorCompany->company_name ?? config('app.name', 'Aaranya');
    $brandTagline = $errorCompany->brand_tagline ?: 'Premium Indian fashion';
    $homeUrl = route('home');
    $refreshUrl = url()->current();
    $newArrivalsUrl = \Illuminate\Support\Facades\Route::has('categories.show')
        ? route('categories.show', 'new-arrivals')
        : null;
    $shoppingUrl = $newArrivalsUrl ?? $homeUrl;
@endphp

<style>
    .error-page {
        min-height: clamp(560px, 72vh, 760px);
        display: grid;
        place-items: center;
        padding: 5rem 1rem;
        background:
            radial-gradient(circle at 18% 18%, rgba(202, 127, 76, 0.12), transparent 28%),
            radial-gradient(circle at 82% 78%, rgba(77, 48, 29, 0.08), transparent 26%),
            linear-gradient(180deg, #fff9f4 0%, #f7efe8 100%);
    }

    .error-card {
        width: min(100%, 880px);
        display: grid;
        grid-template-columns: minmax(0, 1.05fr) minmax(240px, 0.95fr);
        align-items: center;
        gap: clamp(1.5rem, 4vw, 3.15rem);
        padding: clamp(1.25rem, 3.2vw, 2.8rem);
        border: 1px solid rgba(80, 49, 30, 0.1);
        border-radius: 2rem;
        background: rgba(255, 255, 255, 0.82);
        box-shadow: 0 28px 80px rgba(45, 29, 18, 0.12);
        backdrop-filter: blur(18px);
    }

    .error-kicker {
        margin: 0 0 0.75rem;
        color: #a45d31;
        font-size: 0.66rem;
        font-weight: 900;
        letter-spacing: 0.24em;
        text-transform: uppercase;
    }

    .error-title {
        max-width: 520px;
        margin: 0;
        color: #241711;
        font-family: var(--display-font);
        font-size: clamp(2.2rem, 5.8vw, 4.45rem);
        font-weight: 700;
        line-height: 0.95;
    }

    .error-copy {
        max-width: 470px;
        margin: 1rem 0 0;
        color: #6f625a;
        font-size: clamp(0.92rem, 1.6vw, 1rem);
        line-height: 1.7;
    }

    .error-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.7rem;
        margin-top: 1.55rem;
    }

    .error-actions .btn {
        min-height: 2.65rem;
        padding-inline: 1.15rem;
        font-weight: 800;
    }

    .error-secondary {
        border: 1px solid rgba(80, 49, 30, 0.16);
        background: #fff;
        color: #4a2d1c;
    }

    .error-secondary:hover,
    .error-secondary:focus {
        border-color: rgba(80, 49, 30, 0.28);
        color: #2d1d12;
        background: #fffaf6;
    }

    .error-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-top: 1.35rem;
        padding-top: 1.1rem;
        border-top: 1px solid rgba(80, 49, 30, 0.1);
    }

    .error-brand {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        min-width: 0;
    }

    .error-brand-mark {
        display: grid;
        place-items: center;
        overflow: hidden;
        width: 2.8rem;
        height: 2.8rem;
        flex: 0 0 auto;
        border-radius: 50%;
        background: #7b421f;
        color: #fff;
        font-family: var(--display-font);
        font-size: 1.35rem;
        font-weight: 700;
    }

    .error-brand-mark img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .error-brand strong,
    .error-brand small {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .error-brand strong {
        color: #241711;
        font-size: 0.98rem;
        font-weight: 900;
    }

    .error-brand small {
        color: #8a7b70;
        font-size: 0.76rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .error-footer-links {
        display: flex;
        gap: 0.7rem;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .error-footer-links a {
        color: #7b421f;
        font-size: 0.86rem;
        font-weight: 900;
        text-decoration: none;
    }

    .error-footer-links a:hover,
    .error-footer-links a:focus {
        color: #3b2617;
        text-decoration: underline;
    }

    .error-visual {
        position: relative;
        min-height: 300px;
        display: grid;
        place-items: center;
    }

    .error-number {
        position: absolute;
        color: rgba(123, 66, 31, 0.08);
        font-family: var(--display-font);
        font-size: clamp(6.6rem, 14vw, 11.5rem);
        font-weight: 700;
        line-height: 1;
    }

    .error-tools-bag {
        position: relative;
        width: min(58vw, 225px);
        aspect-ratio: 0.86;
        border: 0.75rem solid #7b421f;
        border-radius: 1.7rem 1.7rem 2.1rem 2.1rem;
        background:
            linear-gradient(135deg, rgba(255, 255, 255, 0.92), rgba(255, 247, 240, 0.86)),
            repeating-linear-gradient(45deg, rgba(123, 66, 31, 0.055) 0 10px, transparent 10px 20px);
        box-shadow: 0 24px 48px rgba(59, 38, 23, 0.18);
    }

    .error-tools-bag::before {
        content: "";
        position: absolute;
        left: 50%;
        top: -2.85rem;
        width: 42%;
        height: 3.8rem;
        transform: translateX(-50%);
        border: 0.54rem solid #7b421f;
        border-bottom: 0;
        border-radius: 5rem 5rem 0 0;
    }

    .error-tool {
        position: absolute;
        left: 50%;
        top: 52%;
        width: 56%;
        height: 0.42rem;
        border-radius: 999px;
        background: #b66b3b;
        transform-origin: center;
    }

    .error-tool:first-child {
        transform: translate(-50%, -50%) rotate(35deg);
    }

    .error-tool:last-child {
        transform: translate(-50%, -50%) rotate(-35deg);
        background: #7b421f;
    }

    .error-tool::before,
    .error-tool::after {
        content: "";
        position: absolute;
        top: 50%;
        width: 0.85rem;
        height: 0.85rem;
        transform: translateY(-50%);
        border-radius: 50%;
        background: inherit;
    }

    .error-tool::before {
        left: -0.3rem;
    }

    .error-tool::after {
        right: -0.3rem;
    }

    @media (max-width: 991.98px) {
        .error-card {
            grid-template-columns: 1fr;
            text-align: center;
        }

        .error-copy {
            margin-inline: auto;
        }

        .error-actions {
            justify-content: center;
        }

        .error-visual {
            order: -1;
            min-height: 250px;
        }

        .error-footer {
            flex-direction: column;
            text-align: center;
        }

        .error-footer-links {
            justify-content: center;
        }
    }

    @media (max-width: 575.98px) {
        .error-page {
            padding: 2.5rem 0.75rem;
        }

        .error-card {
            border-radius: 1.35rem;
        }

        .error-actions {
            align-items: stretch;
            flex-direction: column;
        }

        .error-actions .btn {
            width: 100%;
        }

        .error-visual {
            min-height: 210px;
        }

        .error-tools-bag {
            width: min(64vw, 180px);
            border-width: 0.62rem;
            border-radius: 1.35rem 1.35rem 1.75rem 1.75rem;
        }
    }
</style>

<section class="error-page" aria-labelledby="error-title-503">
    <div class="error-card">
        <div>
            <p class="error-kicker">Maintenance Mode</p>
            <h1 class="error-title" id="error-title-503">We'll Be Back Soon</h1>
            <p class="error-copy">Our store is currently undergoing maintenance.</p>

            <div class="error-actions">
                <a class="btn btn-brand rounded-pill" href="{{ $refreshUrl }}">Refresh</a>
                <a class="btn rounded-pill error-secondary" href="{{ $homeUrl }}">Home</a>
            </div>

            <div class="error-footer">
                <div class="error-brand">
                    <span class="error-brand-mark">
                        @if ($errorCompany?->logoUrl())
                            <img src="{{ $errorCompany->logoUrl() }}" alt="{{ $brandName }} logo">
                        @else
                            {{ strtoupper(substr($brandName, 0, 1)) }}
                        @endif
                    </span>
                    <span>
                        <strong>{{ $brandName }}</strong>
                        <small>{{ $brandTagline }}</small>
                    </span>
                </div>
                <div class="error-footer-links">
                    <a href="{{ $homeUrl }}">Return to Homepage</a>
                    <a href="{{ $shoppingUrl }}">Continue Shopping</a>
                </div>
            </div>
        </div>

        <div class="error-visual" aria-hidden="true">
            <div class="error-number">503</div>
            <div class="error-tools-bag">
                <span class="error-tool"></span>
                <span class="error-tool"></span>
            </div>
        </div>
    </div>
</section>
@endsection

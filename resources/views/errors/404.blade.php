@extends('layouts.app')

@section('page_title', 'Page Not Found | Aaranya')
@section('meta_description', 'The page you are looking for could not be found on Aaranya.')
@section('meta_robots', 'noindex,follow')

@section('content')
@php
    $homeUrl = route('home');
    $newArrivalsUrl = \Illuminate\Support\Facades\Route::has('categories.show')
        ? route('categories.show', 'new-arrivals')
        : null;
    $shoppingUrl = $newArrivalsUrl ?? $homeUrl;
@endphp

<style>
    .error-404-page {
        min-height: clamp(560px, 72vh, 760px);
        display: grid;
        place-items: center;
        padding: 5rem 1rem;
        background:
            radial-gradient(circle at 18% 18%, rgba(202, 127, 76, 0.12), transparent 28%),
            radial-gradient(circle at 82% 78%, rgba(77, 48, 29, 0.08), transparent 26%),
            linear-gradient(180deg, #fff9f4 0%, #f7efe8 100%);
    }

    .error-404-card {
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

    .error-404-kicker {
        margin: 0 0 0.75rem;
        color: #a45d31;
        font-size: 0.66rem;
        font-weight: 900;
        letter-spacing: 0.24em;
        text-transform: uppercase;
    }

    .error-404-title {
        max-width: 520px;
        margin: 0;
        color: #241711;
        font-family: var(--display-font);
        font-size: clamp(2.2rem, 5.8vw, 4.45rem);
        font-weight: 700;
        line-height: 0.95;
    }

    .error-404-copy {
        max-width: 470px;
        margin: 1rem 0 0;
        color: #6f625a;
        font-size: clamp(0.92rem, 1.6vw, 1rem);
        line-height: 1.7;
    }

    .error-404-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.7rem;
        margin-top: 1.55rem;
    }

    .error-404-actions .btn {
        min-height: 2.65rem;
        padding-inline: 1.15rem;
        font-weight: 800;
    }

    .error-404-secondary {
        border: 1px solid rgba(80, 49, 30, 0.16);
        background: #fff;
        color: #4a2d1c;
    }

    .error-404-secondary:hover,
    .error-404-secondary:focus {
        border-color: rgba(80, 49, 30, 0.28);
        color: #2d1d12;
        background: #fffaf6;
    }

    .error-404-link {
        display: inline-flex;
        margin-top: 0.8rem;
        color: #7b421f;
        font-size: 0.92rem;
        font-weight: 900;
        text-decoration: none;
    }

    .error-404-link:hover,
    .error-404-link:focus {
        color: #3b2617;
        text-decoration: underline;
    }

    .error-404-visual {
        position: relative;
        min-height: 300px;
        display: grid;
        place-items: center;
    }

    .error-404-number {
        position: absolute;
        inset: auto;
        color: rgba(123, 66, 31, 0.08);
        font-family: var(--display-font);
        font-size: clamp(6.6rem, 14vw, 11.5rem);
        font-weight: 700;
        line-height: 1;
    }

    .error-404-bag {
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

    .error-404-bag::before {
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
        background: transparent;
    }

    .error-404-bag::after {
        content: "";
        position: absolute;
        left: 50%;
        top: 47%;
        width: 46%;
        height: 0.38rem;
        transform: translate(-50%, -50%) rotate(-12deg);
        border-radius: 999px;
        background: #b66b3b;
        box-shadow: 0 1.12rem 0 #b66b3b;
        opacity: 0.9;
    }

    .error-404-bag-mark {
        position: absolute;
        right: 1rem;
        bottom: 1rem;
        display: grid;
        place-items: center;
        width: 2.85rem;
        height: 2.85rem;
        border-radius: 50%;
        background: #3b2617;
        color: #fff;
        font-family: var(--display-font);
        font-size: 1.5rem;
        font-weight: 700;
    }

    @media (max-width: 991.98px) {
        .error-404-card {
            grid-template-columns: 1fr;
            text-align: center;
        }

        .error-404-copy {
            margin-inline: auto;
        }

        .error-404-actions {
            justify-content: center;
        }

        .error-404-visual {
            order: -1;
            min-height: 250px;
        }
    }

    @media (max-width: 575.98px) {
        .error-404-page {
            padding: 2.5rem 0.75rem;
        }

        .error-404-card {
            border-radius: 1.35rem;
        }

        .error-404-actions {
            align-items: stretch;
            flex-direction: column;
        }

        .error-404-actions .btn {
            width: 100%;
        }

        .error-404-visual {
            min-height: 210px;
        }

        .error-404-bag {
            width: min(64vw, 180px);
            border-width: 0.62rem;
            border-radius: 1.35rem 1.35rem 1.75rem 1.75rem;
        }
    }
</style>

<section class="error-404-page" aria-labelledby="error-404-title">
    <div class="error-404-card">
        <div>
            <p class="error-404-kicker">Page Not Found</p>
            <h1 class="error-404-title" id="error-404-title">Oops, this page wandered off.</h1>
            <p class="error-404-copy">
                The page you are looking for may have been moved, deleted, or never existed.
            </p>

            <div class="error-404-actions">
                <a class="btn btn-brand rounded-pill" href="{{ $homeUrl }}">Back to Home</a>
                <a class="btn rounded-pill error-404-secondary" href="{{ $shoppingUrl }}">Continue Shopping</a>
            </div>

            @if ($newArrivalsUrl)
                <a class="error-404-link" href="{{ $newArrivalsUrl }}">View New Arrivals</a>
            @endif
        </div>

        <div class="error-404-visual" aria-hidden="true">
            <div class="error-404-number">404</div>
            <div class="error-404-bag">
                <span class="error-404-bag-mark">A</span>
            </div>
        </div>
    </div>
</section>
@endsection

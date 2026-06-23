@extends('layouts.app')

@section('page_title', 'Reset Password | ' . config('app.name', 'Aaranya'))

@section('content')
    <section class="recovery-page-shell">
        <div class="recovery-card recovery-card--reset soft-card">
            <span class="section-kicker">Secure reset</span>
            <h1 class="display-font mb-1">Create a new password</h1>
            <p class="meta-note mb-4">Choose a strong password to protect your Aaranya account.</p>

            @if (session('status'))
                <div class="alert alert-success rounded-4 border-0 shadow-sm mb-4" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4" role="alert">
                    <div class="fw-semibold mb-1">We could not update your password.</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="auth-form recovery-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                        <div class="mb-3">
                            <label for="reset-email" class="form-label">Email address</label>
                            <input
                                id="reset-email"
                                name="email"
                                type="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $email) }}"
                                placeholder="you@example.com"
                                autocomplete="email"
                                required
                            >
                            @error('email')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="reset-password" class="form-label">New password</label>
                            <div class="auth-password-field">
                                <input
                                    id="reset-password"
                                    name="password"
                                    type="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    placeholder="Minimum 8 characters"
                                    autocomplete="new-password"
                                    data-password-input
                                    required
                                >
                                <button
                                    type="button"
                                    class="auth-password-toggle"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                    data-password-toggle
                                    data-password-target="#reset-password"
                                >
                                    <svg class="auth-password-icon auth-password-icon-show" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M2.1 12C3.9 7.6 8.1 4.6 12 4.6S20.1 7.6 21.9 12C20.1 16.4 15.9 19.4 12 19.4S3.9 16.4 2.1 12Zm9.9-4.4A4.4 4.4 0 1 0 16.4 12a4.4 4.4 0 0 0-4.4-4.4Zm0 2.1A2.3 2.3 0 1 1 9.7 12a2.3 2.3 0 0 1 2.3-2.3Z" fill="currentColor"/>
                                    </svg>
                                    <svg class="auth-password-icon auth-password-icon-hide" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M3.3 4.7 19.3 20.7l-1.4 1.4-2.1-2.1c-1.1.3-2.4.5-3.8.5-3.9 0-8.1-3-9.9-7.4a14.9 14.9 0 0 1 4-5.5L1.9 6.1l1.4-1.4Zm6 6L7.4 9.4A4.4 4.4 0 0 0 6.6 12 4.4 4.4 0 0 0 12 16.4c.9 0 1.7-.2 2.5-.5l-1.7-1.7a2.3 2.3 0 0 1-3.5-2.2Zm5.1 5.1-1.4-1.4A4.4 4.4 0 0 0 17.4 12c-1-2.9-4.1-5-5.4-5-.4 0-.9.1-1.3.2l-1.5-1.5c.9-.3 1.8-.4 2.8-.4 3.9 0 8.1 3 9.9 7.4-.6 1.4-1.5 2.7-2.7 3.8Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="reset-password-confirmation" class="form-label">Confirm password</label>
                            <div class="auth-password-field">
                                <input
                                    id="reset-password-confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    class="form-control"
                                    placeholder="Repeat new password"
                                    autocomplete="new-password"
                                    data-password-input
                                    required
                                >
                                <button
                                    type="button"
                                    class="auth-password-toggle"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                    data-password-toggle
                                    data-password-target="#reset-password-confirmation"
                                >
                                    <svg class="auth-password-icon auth-password-icon-show" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M2.1 12C3.9 7.6 8.1 4.6 12 4.6S20.1 7.6 21.9 12C20.1 16.4 15.9 19.4 12 19.4S3.9 16.4 2.1 12Zm9.9-4.4A4.4 4.4 0 1 0 16.4 12a4.4 4.4 0 0 0-4.4-4.4Zm0 2.1A2.3 2.3 0 1 1 9.7 12a2.3 2.3 0 0 1 2.3-2.3Z" fill="currentColor"/>
                                    </svg>
                                    <svg class="auth-password-icon auth-password-icon-hide" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path d="M3.3 4.7 19.3 20.7l-1.4 1.4-2.1-2.1c-1.1.3-2.4.5-3.8.5-3.9 0-8.1-3-9.9-7.4a14.9 14.9 0 0 1 4-5.5L1.9 6.1l1.4-1.4Zm6 6L7.4 9.4A4.4 4.4 0 0 0 6.6 12 4.4 4.4 0 0 0 12 16.4c.9 0 1.7-.2 2.5-.5l-1.7-1.7a2.3 2.3 0 0 1-3.5-2.2Zm5.1 5.1-1.4-1.4A4.4 4.4 0 0 0 17.4 12c-1-2.9-4.1-5-5.4-5-.4 0-.9.1-1.3.2l-1.5-1.5c.9-.3 1.8-.4 2.8-.4 3.9 0 8.1 3 9.9 7.4-.6 1.4-1.5 2.7-2.7 3.8Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-brand w-100 mt-3">Reset password</button>

                        <div class="recovery-back-link mt-3">
                            <a href="{{ route('login') }}" class="small fw-semibold text-decoration-none auth-forgot-link">Back to login</a>
                        </div>
            </form>
        </div>
    </section>
@endsection

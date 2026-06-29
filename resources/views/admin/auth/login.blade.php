<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login | Aaranya Admin</title>
    @include('partials.favicon')
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="admin-login-body">
    <main class="admin-login-shell">
        <section class="admin-login-card">
            <div class="admin-login-brand">
                <span class="admin-login-mark">A</span>
                <div>
                    <p class="admin-kicker mb-1">Aaranya Admin</p>
                    <h1>Secure sign in</h1>
                </div>
            </div>

            <p class="admin-login-subtitle">Secure access for administrators only. Public registration is disabled.</p>

            @if ($errors->any())
                <div class="admin-alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" class="admin-form">
                @csrf
                <div>
                    <label for="admin-email">Email address</label>
                    <input id="admin-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="admin-login-input">
                </div>
                <div>
                    <label for="admin-password">Password</label>
                    <div class="admin-password-field">
                        <input id="admin-password" type="password" name="password" autocomplete="current-password" required class="admin-login-input" data-password-input>
                        <button
                            type="button"
                            class="admin-password-toggle password-toggle"
                            aria-label="Show password"
                            aria-pressed="false"
                            data-password-toggle
                            data-password-target="#admin-password"
                        >
                            <svg class="auth-password-icon auth-password-icon-show" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="fill:#7a4b2a;stroke:#7a4b2a;color:#7a4b2a;">
                                <path d="M2.1 12C3.9 7.6 8.1 4.6 12 4.6S20.1 7.6 21.9 12C20.1 16.4 15.9 19.4 12 19.4S3.9 16.4 2.1 12Zm9.9-4.4A4.4 4.4 0 1 0 16.4 12a4.4 4.4 0 0 0-4.4-4.4Zm0 2.1A2.3 2.3 0 1 1 9.7 12a2.3 2.3 0 0 1 2.3-2.3Z" fill="#7a4b2a" stroke="#7a4b2a"/>
                            </svg>
                            <svg class="auth-password-icon auth-password-icon-hide" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="fill:#7a4b2a;stroke:#7a4b2a;color:#7a4b2a;">
                                <path d="M3.3 4.7 19.3 20.7l-1.4 1.4-2.1-2.1c-1.1.3-2.4.5-3.8.5-3.9 0-8.1-3-9.9-7.4a14.9 14.9 0 0 1 4-5.5L1.9 6.1l1.4-1.4Zm6 6L7.4 9.4A4.4 4.4 0 0 0 6.6 12 4.4 4.4 0 0 0 12 16.4c.9 0 1.7-.2 2.5-.5l-1.7-1.7a2.3 2.3 0 0 1-3.5-2.2Zm5.1 5.1-1.4-1.4A4.4 4.4 0 0 0 17.4 12c-1-2.9-4.1-5-5.4-5-.4 0-.9.1-1.3.2l-1.5-1.5c.9-.3 1.8-.4 2.8-.4 3.9 0 8.1 3 9.9 7.4-.6 1.4-1.5 2.7-2.7 3.8Z" fill="#7a4b2a" stroke="#7a4b2a"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="admin-login-button">Login to admin</button>
            </form>
        </section>
    </main>
</body>
</html>

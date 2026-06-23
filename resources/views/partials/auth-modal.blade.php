@php
    $authModalOpen = session('auth_open') || $errors->login->any() || $errors->register->any();
    $authTab = session('auth_tab', $errors->register->any() ? 'register' : 'login');
@endphp

<div
    class="modal fade auth-modal"
    id="authModal"
    tabindex="-1"
    aria-labelledby="authModalLabel"
    aria-hidden="true"
    data-auth-open="{{ $authModalOpen ? '1' : '0' }}"
    data-auth-tab="{{ $authTab }}"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0 align-items-start">
                <div>
                    <h2 class="modal-title h4 display-font mb-1" id="authModalLabel">Welcome back</h2>
                    <p class="meta-note mb-0">Sign in or create an account to keep shopping smooth.</p>
                </div>
                <button type="button" class="btn-close ms-3 mt-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body pt-3">
                @if (session('auth_success'))
                    <div class="alert alert-success rounded-4 border-0 mb-4">
                        {{ session('auth_success') }}
                    </div>
                @endif

                <ul class="nav auth-tabs mb-4" id="authTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link {{ $authTab === 'login' ? 'active' : '' }}"
                            id="login-tab"
                            data-bs-toggle="pill"
                            data-bs-target="#login-pane"
                            type="button"
                            role="tab"
                            aria-controls="login-pane"
                            aria-selected="{{ $authTab === 'login' ? 'true' : 'false' }}"
                        >
                            Login
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button
                            class="nav-link {{ $authTab === 'register' ? 'active' : '' }}"
                            id="register-tab"
                            data-bs-toggle="pill"
                            data-bs-target="#register-pane"
                            type="button"
                            role="tab"
                            aria-controls="register-pane"
                            aria-selected="{{ $authTab === 'register' ? 'true' : 'false' }}"
                        >
                            Register
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="authTabsContent">
                    <div class="tab-pane fade {{ $authTab === 'login' ? 'show active' : '' }}" id="login-pane" role="tabpanel" aria-labelledby="login-tab" tabindex="0">
                        <form action="{{ route('auth.login') }}" method="POST" class="auth-form">
                            @csrf
                            <div class="mb-3">
                                <label for="login-identifier" class="form-label">Email or mobile number</label>
                                <input
                                    id="login-identifier"
                                    name="identifier"
                                    type="text"
                                    class="form-control @error('identifier', 'login') is-invalid @enderror"
                                    placeholder="you@example.com or 9876543210"
                                    value="{{ old('identifier') }}"
                                    autocomplete="username"
                                    inputmode="email"
                                >
                                @error('identifier', 'login')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="login-password" class="form-label">Password</label>
                                <div class="auth-password-field">
                                    <input
                                        id="login-password"
                                        name="password"
                                        type="password"
                                        class="form-control @error('password', 'login') is-invalid @enderror"
                                        placeholder="Enter your password"
                                        autocomplete="current-password"
                                        data-password-input
                                    >
                                    <button
                                        type="button"
                                        class="auth-password-toggle"
                                        aria-label="Show password"
                                        aria-pressed="false"
                                        data-password-toggle
                                        data-password-target="#login-password"
                                    >
                                        <svg class="auth-password-icon auth-password-icon-show" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M2.1 12C3.9 7.6 8.1 4.6 12 4.6S20.1 7.6 21.9 12C20.1 16.4 15.9 19.4 12 19.4S3.9 16.4 2.1 12Zm9.9-4.4A4.4 4.4 0 1 0 16.4 12a4.4 4.4 0 0 0-4.4-4.4Zm0 2.1A2.3 2.3 0 1 1 9.7 12a2.3 2.3 0 0 1 2.3-2.3Z" fill="currentColor"/>
                                        </svg>
                                        <svg class="auth-password-icon auth-password-icon-hide" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M3.3 4.7 19.3 20.7l-1.4 1.4-2.1-2.1c-1.1.3-2.4.5-3.8.5-3.9 0-8.1-3-9.9-7.4a14.9 14.9 0 0 1 4-5.5L1.9 6.1l1.4-1.4Zm6 6L7.4 9.4A4.4 4.4 0 0 0 6.6 12 4.4 4.4 0 0 0 12 16.4c.9 0 1.7-.2 2.5-.5l-1.7-1.7a2.3 2.3 0 0 1-3.5-2.2Zm5.1 5.1-1.4-1.4A4.4 4.4 0 0 0 17.4 12c-1-2.9-4.1-5-5.4-5-.4 0-.9.1-1.3.2l-1.5-1.5c.9-.3 1.8-.4 2.8-.4 3.9 0 8.1 3 9.9 7.4-.6 1.4-1.5 2.7-2.7 3.8Z" fill="currentColor"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('password', 'login')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-3 mb-4 flex-wrap">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="rememberMe" name="remember" @checked(old('remember'))>
                                    <label class="form-check-label" for="rememberMe">Remember me</label>
                                </div>
                                <a class="small fw-semibold text-decoration-none auth-forgot-link" href="{{ route('password.request') }}">Forgot password?</a>
                            </div>

                            <button type="submit" class="btn btn-brand btn-lg w-100">Login</button>
                        </form>
                    </div>

                    <div class="tab-pane fade {{ $authTab === 'register' ? 'show active' : '' }}" id="register-pane" role="tabpanel" aria-labelledby="register-tab" tabindex="0">
                        <form action="{{ route('auth.register') }}" method="POST" class="auth-form">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="register-first-name" class="form-label">First name</label>
                                    <input
                                        id="register-first-name"
                                        name="first_name"
                                        type="text"
                                        class="form-control @error('first_name', 'register') is-invalid @enderror"
                                        placeholder="Aarav"
                                        value="{{ old('first_name') }}"
                                        autocomplete="given-name"
                                    >
                                    @error('first_name', 'register')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="register-last-name" class="form-label">Last name</label>
                                    <input
                                        id="register-last-name"
                                        name="last_name"
                                        type="text"
                                        class="form-control @error('last_name', 'register') is-invalid @enderror"
                                        placeholder="Mehta"
                                        value="{{ old('last_name') }}"
                                        autocomplete="family-name"
                                    >
                                    @error('last_name', 'register')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row g-3 mt-0">
                                <div class="col-md-6">
                                    <label for="register-email" class="form-label">Email address</label>
                                    <input
                                        id="register-email"
                                        name="email"
                                        type="email"
                                        class="form-control @error('email', 'register') is-invalid @enderror"
                                        placeholder="you@example.com"
                                        value="{{ old('email') }}"
                                        autocomplete="email"
                                    >
                                    @error('email', 'register')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="register-mobile" class="form-label">Mobile number</label>
                                    <input
                                        id="register-mobile"
                                        name="mobile"
                                        type="tel"
                                        class="form-control @error('mobile', 'register') is-invalid @enderror"
                                        placeholder="9876543210"
                                        value="{{ old('mobile') }}"
                                        autocomplete="tel"
                                        inputmode="numeric"
                                        pattern="[6-9][0-9]{9}"
                                    >
                                    @error('mobile', 'register')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row g-3 mt-0">
                                <div class="col-md-6">
                                    <label for="register-password" class="form-label">Password</label>
                                    <div class="auth-password-field">
                                        <input
                                            id="register-password"
                                            name="password"
                                            type="password"
                                            class="form-control @error('password', 'register') is-invalid @enderror"
                                            placeholder="Minimum 8 characters"
                                            autocomplete="new-password"
                                            data-password-input
                                        >
                                        <button
                                            type="button"
                                            class="auth-password-toggle"
                                            aria-label="Show password"
                                            aria-pressed="false"
                                            data-password-toggle
                                            data-password-target="#register-password"
                                        >
                                            <svg class="auth-password-icon auth-password-icon-show" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                <path d="M2.1 12C3.9 7.6 8.1 4.6 12 4.6S20.1 7.6 21.9 12C20.1 16.4 15.9 19.4 12 19.4S3.9 16.4 2.1 12Zm9.9-4.4A4.4 4.4 0 1 0 16.4 12a4.4 4.4 0 0 0-4.4-4.4Zm0 2.1A2.3 2.3 0 1 1 9.7 12a2.3 2.3 0 0 1 2.3-2.3Z" fill="currentColor"/>
                                            </svg>
                                            <svg class="auth-password-icon auth-password-icon-hide" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                <path d="M3.3 4.7 19.3 20.7l-1.4 1.4-2.1-2.1c-1.1.3-2.4.5-3.8.5-3.9 0-8.1-3-9.9-7.4a14.9 14.9 0 0 1 4-5.5L1.9 6.1l1.4-1.4Zm6 6L7.4 9.4A4.4 4.4 0 0 0 6.6 12 4.4 4.4 0 0 0 12 16.4c.9 0 1.7-.2 2.5-.5l-1.7-1.7a2.3 2.3 0 0 1-3.5-2.2Zm5.1 5.1-1.4-1.4A4.4 4.4 0 0 0 17.4 12c-1-2.9-4.1-5-5.4-5-.4 0-.9.1-1.3.2l-1.5-1.5c.9-.3 1.8-.4 2.8-.4 3.9 0 8.1 3 9.9 7.4-.6 1.4-1.5 2.7-2.7 3.8Z" fill="currentColor"/>
                                            </svg>
                                        </button>
                                    </div>
                                    @error('password', 'register')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="register-password-confirmation" class="form-label">Confirm password</label>
                                    <div class="auth-password-field">
                                        <input
                                            id="register-password-confirmation"
                                            name="password_confirmation"
                                            type="password"
                                            class="form-control"
                                            placeholder="Repeat password"
                                            autocomplete="new-password"
                                            data-password-input
                                        >
                                        <button
                                            type="button"
                                            class="auth-password-toggle"
                                            aria-label="Show password"
                                            aria-pressed="false"
                                            data-password-toggle
                                            data-password-target="#register-password-confirmation"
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
                            </div>

                            <button type="submit" class="btn btn-brand btn-lg w-100 mt-4">Create account</button>
                            <p class="small text-muted mt-3 mb-0">By creating an account you agree to receive order and promotional updates from Aaranya.</p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

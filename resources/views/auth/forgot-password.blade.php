@extends('layouts.app')

@section('page_title', 'Forgot Password | ' . config('app.name', 'Aaranya'))

@section('content')
    <section class="recovery-page-shell">
        <div class="recovery-card soft-card">
            <span class="section-kicker">Account access</span>
            <h1 class="display-font mb-1">Forgot your password?</h1>
            <p class="meta-note mb-4">Enter your registered email and we will send a secure reset link.</p>

            @if (session('status'))
                <div class="alert alert-success rounded-4 border-0 shadow-sm mb-4" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="auth-form recovery-form">
                @csrf
                <div class="mb-4">
                    <label for="forgot-email" class="form-label">Email address</label>
                    <input
                        id="forgot-email"
                        name="email"
                        type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-brand w-100">Send reset link</button>

                <div class="d-flex flex-column gap-2 mt-3">
                    <a href="{{ route('login') }}" class="small fw-semibold text-decoration-none auth-forgot-link">Back to login</a>
                    @if (app()->environment('local') && config('mail.default') === 'log')
                        <p class="recovery-note mb-0">Local note: reset link will be written to log/Mailpit unless SMTP is configured.</p>
                    @endif
                </div>
            </form>
        </div>
    </section>
@endsection

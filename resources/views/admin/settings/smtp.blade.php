@extends('layouts.admin')

@section('page_title', 'SMTP Settings')
@section('heading', 'SMTP settings')

@section('content')
@php
    $hasSavedPassword = filled($setting?->getRawOriginal('smtp_password'));
    $mailer = old('mailer', $setting->mailer ?? config('mail.default', 'smtp'));
    $encryption = old('encryption', $setting->encryption ?? 'null') ?: 'null';
@endphp

<form class="admin-form payment-settings-form smtp-settings-form" action="{{ route('admin.settings.smtp.update') }}" method="POST">
    @csrf
    @method('PUT')

    <section class="admin-card admin-form-card admin-form-card--wide payment-settings-card smtp-settings-card">
        <div class="admin-card-header payment-settings-card-header">
            <div>
                <p class="admin-kicker mb-1">Mail delivery</p>
                <h2>SMTP configuration</h2>
            </div>
        </div>

        <div class="smtp-settings-note">
            For Gmail, use Google App Password, not normal Gmail password.
        </div>

        <div class="payment-settings-grid smtp-settings-grid">
            <div class="payment-field">
                <label for="mailer">Mailer / Driver</label>
                <select id="mailer" name="mailer" required>
                    <option value="smtp" @selected($mailer === 'smtp')>SMTP</option>
                    <option value="log" @selected($mailer === 'log')>Log</option>
                </select>
                @error('mailer') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="encryption">Encryption</label>
                <select id="encryption" name="encryption">
                    <option value="null" @selected($encryption === 'null')>None</option>
                    <option value="tls" @selected($encryption === 'tls')>TLS</option>
                    <option value="ssl" @selected($encryption === 'ssl')>SSL</option>
                </select>
                @error('encryption') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="smtp-host">SMTP Host</label>
                <input id="smtp-host" name="host" value="{{ old('host', $setting->host ?? config('mail.mailers.smtp.host')) }}" placeholder="smtp.gmail.com">
                @error('host') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="smtp-port">SMTP Port</label>
                <input id="smtp-port" type="number" min="1" max="65535" name="port" value="{{ old('port', $setting->port ?? config('mail.mailers.smtp.port')) }}" placeholder="587">
                @error('port') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="smtp-username">SMTP Username</label>
                <input id="smtp-username" name="username" value="{{ old('username', $setting->username ?? config('mail.mailers.smtp.username')) }}" autocomplete="username">
                @error('username') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="smtp-password">SMTP Password</label>
                <div class="payment-secret-field">
                    <input id="smtp-password" type="password" name="smtp_password" value="" placeholder="{{ $hasSavedPassword ? $masker->mask('saved') : 'Not saved' }}" autocomplete="new-password" data-password-input>
                    <button type="button" aria-label="Show password" aria-pressed="false" data-password-toggle data-password-target="#smtp-password">
                        <span aria-hidden="true">Show</span>
                    </button>
                </div>
                @error('smtp_password') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="from-email">From Email</label>
                <input id="from-email" type="email" name="from_email" value="{{ old('from_email', $setting->from_email ?? config('mail.from.address')) }}" required>
                @error('from_email') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="payment-field">
                <label for="from-name">From Name</label>
                <input id="from-name" name="from_name" value="{{ old('from_name', $setting->from_name ?? config('mail.from.name', 'Aaranya')) }}" required>
                @error('from_name') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>

            <label class="payment-switch-row form-check form-switch smtp-active-switch">
                <span>
                    <strong>Is Active</strong>
                    <small>When disabled, Aaranya falls back to the .env mail configuration.</small>
                </span>
                <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $setting->is_active ?? false))>
            </label>
        </div>
    </section>

    <div class="admin-card payment-settings-footer">
        <button type="submit">Save SMTP Settings</button>
    </div>
</form>

<section class="admin-card admin-form-card admin-form-card--wide payment-settings-card smtp-settings-card mt-4">
    <div class="admin-card-header payment-settings-card-header">
        <div>
            <p class="admin-kicker mb-1">Verification</p>
            <h2>Send test email</h2>
        </div>
    </div>

    <form class="admin-form smtp-test-form" action="{{ route('admin.settings.smtp.test') }}" method="POST">
        @csrf
        <div class="payment-settings-grid smtp-test-grid">
            <div class="payment-field">
                <label for="test-email">Test email address</label>
                <input id="test-email" type="email" name="test_email" value="{{ old('test_email') }}" placeholder="name@example.com" required>
                @error('test_email') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div class="smtp-test-action">
                <button type="submit">Send Test Email</button>
            </div>
        </div>
    </form>
</section>
@endsection

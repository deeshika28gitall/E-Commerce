<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerPasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
        ], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user?->is_admin) {
            return back()
                ->withInput($request->only('email'))
                ->with('status', 'Password reset link has been sent to your registered email ID.');
        }

        Password::sendResetLink([
            'email' => $email,
        ]);

        return back()
            ->withInput($request->only('email'))
            ->with('status', 'Password reset link has been sent to your registered email ID.');
    }

    public function edit(Request $request, string $token): View|RedirectResponse
    {
        $email = trim((string) $request->query('email', ''));

        if ($email === '') {
            return redirect()
                ->route('password.request')
                ->with('status', 'Please request a new password reset link.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'password.required' => 'Enter a new password.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Confirm password must match.',
            'password_confirmation.required' => 'Confirm your new password.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user || $user->is_admin) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'This password reset link is invalid or has expired.',
                ]);
        }

        $status = Password::reset([
            'token' => $validated['token'],
            'email' => $email,
            'password' => $validated['password'],
            'password_confirmation' => $request->input('password_confirmation'),
        ], function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('auth_success', 'Your password has been updated. Please sign in with your new password.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'This password reset link is invalid or has expired.',
            ]);
    }
}

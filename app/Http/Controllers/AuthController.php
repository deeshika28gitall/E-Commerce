<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validateWithBag('login', [
            'identifier' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'identifier.required' => 'Enter your email address or mobile number.',
            'password.required' => 'Enter your password.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        $identifier = $this->normalizeIdentifier($validated['identifier']);

        $credentials = ['password' => $validated['password']];

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $credentials['email'] = $identifier;
        } else {
            $credentials['mobile'] = $identifier;
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'identifier' => 'We could not sign you in with those details.',
            ])->errorBag('login');
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('home'))
            ->with([
            'auth_success' => 'Welcome back to Aaranya.',
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validateWithBag('register', [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'first_name.required' => 'Enter your first name.',
            'last_name.required' => 'Enter your last name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'mobile.required' => 'Enter your mobile number.',
            'mobile.regex' => 'Enter a valid Indian 10-digit mobile number.',
            'mobile.unique' => 'This mobile number is already registered.',
            'password.required' => 'Create a password.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Confirm password must match.',
        ]);

        $user = User::create([
            'name' => trim($validated['first_name'].' '.$validated['last_name']),
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => strtolower($validated['email']),
            'mobile' => $validated['mobile'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('home'))
            ->with([
            'auth_success' => 'Your Aaranya account is ready.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function normalizeIdentifier(string $identifier): string
    {
        $identifier = trim($identifier);

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return strtolower($identifier);
        }

        $digits = preg_replace('/\D+/', '', $identifier) ?? '';

        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }
}

<?php

namespace App\Http\Controllers;

use App\Support\LanguagePreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LanguagePreferenceController extends Controller
{
    public function edit(Request $request): View
    {
        $backUrl = $this->safeReturnUrl($request->headers->get('referer')) ?: route('home');

        return view('language-settings', [
            'languages' => LanguagePreference::options(),
            'currentLanguage' => LanguagePreference::current(),
            'backUrl' => $backUrl,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'language' => ['required', Rule::in(array_keys(LanguagePreference::options()))],
            'return_url' => ['nullable', 'string', 'max:2048'],
        ]);

        LanguagePreference::set($validated['language']);

        $returnUrl = $this->safeReturnUrl($validated['return_url'] ?? null);

        return redirect($returnUrl ?: route('language-settings.edit'))
            ->with('cart_success', 'Language preference updated.');
    }

    private function safeReturnUrl(?string $url): ?string
    {
        if (! $url || ! str_starts_with($url, url('/'))) {
            return null;
        }

        if (str_contains($url, route('language-settings.edit'))) {
            return route('home');
        }

        return $url;
    }
}

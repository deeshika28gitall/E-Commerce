<?php

namespace App\Http\Middleware;

use App\Support\LanguagePreference;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin') || $request->is('admin/*')) {
            App::setLocale('en');
            return $next($request);
        }

        $locale = $request->session()->get(LanguagePreference::LOCALE_SESSION_KEY);

        if (! is_string($locale) || $locale === '') {
            $locale = LanguagePreference::locale();
            $request->session()->put(LanguagePreference::LOCALE_SESSION_KEY, $locale);
        }

        App::setLocale($locale);

        return $next($request);
    }
}

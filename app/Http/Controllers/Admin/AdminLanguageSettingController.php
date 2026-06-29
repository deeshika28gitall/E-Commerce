<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LanguageSetting;
use App\Services\Translation\TranslationService;
use App\Support\LanguagePreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminLanguageSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.language', [
            'setting' => LanguagePreference::settings(),
            'languages' => LanguagePreference::allOptions(),
            'providers' => $this->providers(),
            'locales' => $this->locales(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $languageCodes = array_keys(LanguagePreference::allOptions());

        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'country_label' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9\s-]+$/'],
            'default_language' => ['required', Rule::in($languageCodes)],
            'available_languages' => ['required', 'array', 'min:1'],
            'available_languages.*' => ['required', Rule::in($languageCodes)],
            'translation_provider' => ['required', Rule::in(array_keys($this->providers()))],
            'translation_api_key' => ['nullable', 'string', 'max:2048'],
            'translation_api_secret' => ['nullable', 'string', 'max:2048'],
            'translation_api_endpoint' => ['nullable', 'url', 'max:2048'],
            'translation_source_language' => ['required', Rule::in(array_keys($this->locales()))],
            'translation_target_language' => ['required', Rule::in(array_keys($this->locales()))],
            'auto_translate_enabled' => ['nullable', 'boolean'],
            'cache_translations' => ['nullable', 'boolean'],
        ]);

        $availableLanguages = collect($validated['available_languages'])
            ->map(fn ($code) => strtoupper((string) $code))
            ->unique()
            ->values()
            ->all();

        if (! in_array($validated['default_language'], $availableLanguages, true)) {
            return back()
                ->withErrors(['default_language' => 'The default language must be enabled in available languages.'])
                ->withInput();
        }

        $setting = LanguageSetting::query()->latest('id')->first() ?: new LanguageSetting();
        $setting->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'country_label' => strtoupper(trim((string) ($validated['country_label'] ?? ''))) ?: 'IN',
            'default_language' => strtoupper($validated['default_language']),
            'available_languages' => $availableLanguages,
            'translation_provider' => $validated['translation_provider'],
            'translation_api_endpoint' => trim((string) ($validated['translation_api_endpoint'] ?? '')),
            'translation_source_language' => $validated['translation_source_language'],
            'translation_target_language' => $validated['translation_target_language'],
            'auto_translate_enabled' => $request->boolean('auto_translate_enabled'),
            'cache_translations' => $request->boolean('cache_translations'),
        ])->save();

        if ($request->filled('translation_api_key')) {
            $setting->translation_api_key = $validated['translation_api_key'];
        }

        if ($request->filled('translation_api_secret')) {
            $setting->translation_api_secret = $validated['translation_api_secret'];
        }

        $setting->save();

        return redirect()
            ->route('admin.settings.language.edit')
            ->with('admin_success', 'Language settings saved successfully.');
    }

    public function test(Request $request, TranslationService $translationService): RedirectResponse
    {
        $validated = $request->validate([
            'source_text' => ['required', 'string', 'max:5000'],
            'source_language' => ['required', Rule::in(array_keys($this->locales()))],
            'target_language' => ['required', Rule::in(array_keys($this->locales()))],
        ]);

        $translated = $translationService->translate(
            $validated['source_text'],
            $validated['source_language'],
            $validated['target_language']
        );

        return redirect()
            ->route('admin.settings.language.edit')
            ->withInput($request->only(['source_text', 'source_language', 'target_language']))
            ->with('translation_test_output', $translated)
            ->with('admin_success', 'Test translation completed.');
    }

    private function providers(): array
    {
        return [
            'disabled' => 'Disabled',
            'google' => 'Google Translate',
            'deepl' => 'DeepL',
            'libretranslate' => 'LibreTranslate',
            'azure' => 'Azure Translator',
        ];
    }

    private function locales(): array
    {
        return [
            'en' => 'English - en',
            'hi' => 'Hindi - hi',
            'ta' => 'Tamil - ta',
            'te' => 'Telugu - te',
            'kn' => 'Kannada - kn',
            'ml' => 'Malayalam - ml',
            'bn' => 'Bengali - bn',
            'mr' => 'Marathi - mr',
        ];
    }
}

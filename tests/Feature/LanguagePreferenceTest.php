<?php

namespace Tests\Feature;

use App\Support\LanguagePreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguagePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_settings_save_persists_language_and_updates_navbar_code(): void
    {
        $response = $this->post(route('language-settings.update'), [
            'language' => 'HI',
            'return_url' => route('home'),
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas(LanguagePreference::SESSION_KEY, 'HI');
        $response->assertSessionHas(LanguagePreference::LOCALE_SESSION_KEY, 'hi');

        $homeResponse = $this->get(route('home'));

        $homeResponse->assertOk();
        $homeResponse->assertSee('<strong>HI</strong>', false);
        $homeResponse->assertSee('महिलाओं के लिए खरीदें');
    }

    public function test_language_settings_page_renders_selected_language_notice(): void
    {
        $response = $this->withSession([
            LanguagePreference::SESSION_KEY => 'TA',
        ])->get(route('language-settings.edit'));

        $response->assertOk();
        $response->assertSee('வசதிக்கான மொழிபெயர்ப்புகள்');
        $response->assertSee('மொழிபெயர்ப்புகள் வசதிக்காக வழங்கப்படுகின்றன.');
        $response->assertSee('ரத்து செய்');
        $response->assertSee('மாற்றங்களை சேமி');
        $response->assertSee('data-language-settings-page');
        $response->assertSee('data-language-notices');
        $response->assertSee('data-language-buttons');
    }

    public function test_admin_pages_remain_english_when_language_is_changed(): void
    {
        $this->withSession([
            LanguagePreference::SESSION_KEY => 'HI',
            LanguagePreference::LOCALE_SESSION_KEY => 'hi',
        ])->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Admin', false);
    }
}

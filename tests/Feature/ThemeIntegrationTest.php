<?php

namespace Tests\Feature;

use App\Models\ThemeSetting;
use App\Services\CodeBaseHub\AppearanceResolver;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ThemeIntegrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_all_pages_render_successfully_with_dynamic_theme(): void
    {
        $routes = [
            '/',
            '/product',
            '/how-it-works',
            '/solutions',
            '/integrations',
            '/contact',
            '/policy',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
            $response->assertSee('id="cbh-dynamic-theme"', false);
            $response->assertSee('--primary-color:', false);
            $response->assertSee('--cbh-btn-radius:', false);
            $response->assertSee('--cbh-font-family:', false);
        }
    }

    public function test_default_appearance_values_are_configured(): void
    {
        $defaults = config('theme.defaults');

        $this->assertEquals('#7c3aed', $defaults['primary_color']);
        $this->assertEquals('#a855f7', $defaults['accent_color']);
        $this->assertEquals('#070313', $defaults['background_color']);
        $this->assertEquals('#ffffff', $defaults['text_color']);
        $this->assertEquals('Plus Jakarta Sans', $defaults['font_family']);
        $this->assertEquals('pill', $defaults['button_style']);
        $this->assertEquals('boxed', $defaults['layout_mode']);
        $this->assertEquals('sticky', $defaults['navbar_style']);
    }

    public function test_custom_theme_settings_are_applied_dynamically(): void
    {
        config([
            'codebasehub.enabled' => true,
            'codebasehub.website_id' => 7,
            'codebasehub.cache_ttl' => 0,
        ]);

        ThemeSetting::create([
            'central_website_id' => 7,
            'central_theme_id' => 1,
            'theme_name' => 'Custom Red',
            'primary_color' => '#ef4444',
            'button_config' => ['style' => 'rounded'],
            'source' => 'codebasehub',
        ]);

        $service = app(ThemeService::class);

        $this->assertEquals('#ef4444', $service->getPrimaryColor());
        $this->assertEquals('rounded', $service->getButtonStyle());
        $this->assertEquals('8px', $service->getButtonRadius());

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('--primary-color: #ef4444;', false);
        $response->assertSee('--cbh-btn-radius: 8px;', false);
    }

    public function test_fallback_to_defaults_when_database_fails(): void
    {
        config(['codebasehub.enabled' => false]);

        $service = app(ThemeService::class);

        $this->assertEquals('#7c3aed', $service->getPrimaryColor());
        $this->assertEquals('Plus Jakarta Sans', $service->getFontFamily());
        $this->assertEquals('pill', $service->getButtonStyle());
        $this->assertEquals('999px', $service->getButtonRadius());
    }

    public function test_button_style_variations(): void
    {
        $resolver = app(AppearanceResolver::class);

        $this->assertEquals('999px', $resolver->buttonRadiusForStyle('pill'));
        $this->assertEquals('8px', $resolver->buttonRadiusForStyle('rounded'));
        $this->assertEquals('0px', $resolver->buttonRadiusForStyle('square'));
    }
}

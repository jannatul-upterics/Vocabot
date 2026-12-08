<?php

namespace Tests\Feature;

use App\Models\CodeBaseHubSyncLog;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Setting;
use App\Models\ThemeSetting;
use App\Models\User;
use App\Services\CodeBaseHub\AppearanceResolver;
use App\Services\CodeBaseHub\CacheInvalidationService;
use App\Services\CodeBaseHub\CodeBaseHubClient;
use App\Services\CodeBaseHub\CodeBaseHubConfigurationException;
use App\Services\CodeBaseHub\CodeBaseHubRequestException;
use App\Services\CodeBaseHub\CodeBaseHubSyncManager;
use App\Services\CodeBaseHub\PagePushService;
use App\Services\CodeBaseHub\SectionRenderer;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CodeBaseHubIntegrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private string $baseUrl = 'https://central.codebasehub.test';

    private int $websiteId = 7;

    private string $token = 'cbh_secret_test_token_12345';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'codebasehub.enabled' => true,
            'codebasehub.base_url' => $this->baseUrl,
            'codebasehub.website_id' => $this->websiteId,
            'codebasehub.website_domain' => 'vocabot.ai',
            'codebasehub.api_token' => $this->token,
            'codebasehub.sync_timeout' => 10,
            'codebasehub.cache_ttl' => 300,
            'codebasehub.retry_times' => 1,
            'codebasehub.retry_sleep_ms' => 1,
            'codebasehub.download_media' => true,
            'codebasehub.media_disk' => 'public',
        ]);
    }

    // =========================================================================
    // 1. API Client Tests
    // =========================================================================

    public function test_api_client_connects_successfully_with_bearer_authentication(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/site' => Http::response([
                'success' => true,
                'data' => [
                    'website_id' => $this->websiteId,
                    'name' => 'Vocabot Central',
                    'status' => 'active',
                ],
            ], 200),
        ]);

        $site = app(CodeBaseHubClient::class)->getSite();

        $this->assertSame('Vocabot Central', $site['name']);
        Http::assertSent(function ($request) {
            return $request->url() === $this->baseUrl.'/api/v1/site'
                && $request->hasHeader('Authorization', 'Bearer '.$this->token)
                && $request->hasHeader('X-Website-ID', (string) $this->websiteId)
                && $request->hasHeader('X-Website-Domain', 'vocabot.ai');
        });
    }

    public function test_api_client_rejects_invalid_credentials_without_exposing_token(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/site' => Http::response([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401),
        ]);

        Log::spy();

        try {
            app(CodeBaseHubClient::class)->getSite();
            $this->fail('Expected CodeBaseHubRequestException was not thrown.');
        } catch (CodeBaseHubRequestException $e) {
            $this->assertStringNotContainsString($this->token, $e->getMessage());
            $this->assertSame(401, $e->getStatusCode());
        }

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context) {
            return ! str_contains(json_encode($context), $this->token);
        });
    }

    public function test_api_client_handles_request_timeout_safely(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/theme' => function () {
                throw new ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $this->expectException(CodeBaseHubRequestException::class);

        app(CodeBaseHubClient::class)->getTheme();
    }

    public function test_api_client_rejects_invalid_json_payload(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/settings' => Http::response('<html>502 Bad Gateway</html>', 200, [
                'Content-Type' => 'text/html',
            ]),
        ]);

        $this->expectException(CodeBaseHubRequestException::class);

        app(CodeBaseHubClient::class)->getSettings();
    }

    public function test_api_client_retries_safe_get_on_transient_503_then_throws_when_unavailable(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/pages' => Http::sequence()
                ->push(['message' => 'Service Unavailable'], 503)
                ->push(['message' => 'Service Unavailable'], 503),
        ]);

        try {
            app(CodeBaseHubClient::class)->getPages();
            $this->fail('Expected CodeBaseHubRequestException was not thrown.');
        } catch (CodeBaseHubRequestException $e) {
            $this->assertSame(503, $e->getStatusCode());
        }

        Http::assertSentCount(2);
    }

    public function test_api_client_fails_safely_when_disabled_or_missing_configuration(): void
    {
        Http::preventStrayRequests();

        config(['codebasehub.enabled' => false]);
        $this->app->forgetInstance(CodeBaseHubClient::class);

        try {
            app(CodeBaseHubClient::class)->getSite();
            $this->fail('Expected CodeBaseHubConfigurationException when disabled.');
        } catch (CodeBaseHubConfigurationException) {
            $this->assertTrue(true);
        }

        config([
            'codebasehub.enabled' => true,
            'codebasehub.api_token' => '',
        ]);
        $this->app->forgetInstance(CodeBaseHubClient::class);

        $this->expectException(CodeBaseHubConfigurationException::class);
        app(CodeBaseHubClient::class)->getSite();
    }

    // =========================================================================
    // 2. Theme, Site & Settings Synchronization + Appearance Resolution
    // =========================================================================

    public function test_theme_and_site_sync_and_apply_css_variables_to_existing_layout(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/site' => Http::response([
                'success' => true,
                'data' => [
                    'id' => $this->websiteId,
                    'name' => 'Vocabot Enterprise',
                    'description' => 'Central AI voice receptionist platform.',
                    'status' => 'active',
                    'logo_url' => $this->baseUrl.'/storage/branding/vocabot-logo.png',
                    'favicon_url' => $this->baseUrl.'/storage/branding/favicon.png',
                    'contact' => [
                        'email' => 'concierge@vocabot.ai',
                        'phone' => '+1 555 222 3333',
                    ],
                    'social_links' => [
                        'linkedin' => 'https://linkedin.com/company/vocabot',
                    ],
                    'seo_defaults' => [
                        'title' => 'Vocabot Enterprise | AI Receptionist',
                        'description' => 'Central default SEO description.',
                    ],
                ],
            ], 200),
            $this->baseUrl.'/api/v1/theme' => Http::response([
                'success' => true,
                'data' => [
                    'theme_id' => 12,
                    'theme_name' => 'Vocabot Violet Pro',
                    'primary_color' => '#673AB7',
                    'secondary_color' => '#FF9800',
                    'background_color' => '#100824',
                    'surface_color' => '#1a0e38',
                    'text_color' => '#f8fafc',
                    'heading_font' => 'Poppins',
                    'body_font' => 'Inter',
                    'button_style' => 'rounded',
                    'button_radius' => '10px',
                    'navbar_style' => 'sticky',
                    'layout_mode' => 'boxed',
                    'background_image_url' => $this->baseUrl.'/storage/themes/hero-bg.png',
                    'custom_css' => '.custom-cbh-badge { letter-spacing: 0.05em; } </style><script>alert("xss")</script>',
                ],
            ], 200),
            $this->baseUrl.'/storage/*' => Http::response('fake-image-bytes', 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $manager = app(CodeBaseHubSyncManager::class);
        $manager->syncSite();
        $manager->syncTheme();

        $this->assertDatabaseHas('theme_settings', [
            'central_website_id' => $this->websiteId,
            'central_theme_id' => 12,
            'theme_name' => 'Vocabot Violet Pro',
            'primary_color' => '#673AB7',
            'secondary_color' => '#FF9800',
            'heading_font' => 'Poppins',
            'body_font' => 'Inter',
            'source' => 'codebasehub',
        ]);

        $this->assertDatabaseHas('codebasehub_site_profiles', [
            'central_website_id' => $this->websiteId,
            'name' => 'Vocabot Enterprise',
            'contact_email' => 'concierge@vocabot.ai',
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('--site-primary: #673AB7;', false);
        $response->assertSee('--site-secondary: #FF9800;', false);
        $response->assertSee('--primary-color: #673AB7;', false);
        $response->assertSee('--site-heading-font:', false);
        $response->assertSee('Poppins', false);
        $response->assertSee('Inter', false);
        $response->assertSee('concierge@vocabot.ai', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_appearance_resolver_preserves_defaults_when_optional_values_are_missing(): void
    {
        ThemeSetting::create([
            'central_website_id' => $this->websiteId,
            'theme_name' => 'Minimal',
            'primary_color' => '#4f46e5',
            'source' => 'codebasehub',
        ]);

        $resolver = app(AppearanceResolver::class);
        $tokens = $resolver->resolve();

        $this->assertSame('#4f46e5', $tokens['primary_color']);
        $this->assertSame(config('theme.defaults.background_color'), $tokens['background_color']);
        $this->assertSame(config('theme.defaults.font_family'), $tokens['body_font']);
        $this->assertSame('999px', $tokens['button_radius']);
    }

    public function test_settings_sync_updates_without_duplication_preserves_tenant_settings_and_blocks_private_data(): void
    {
        Setting::create([
            'central_website_id' => $this->websiteId,
            'key' => 'vocabot_internal_feature',
            'value' => 'enabled',
            'type' => 'string',
            'group' => 'tenant',
            'visibility' => 'public',
            'is_tenant_owned' => true,
            'source' => 'local',
        ]);

        Setting::create([
            'central_website_id' => $this->websiteId,
            'central_setting_id' => 999,
            'key' => 'removed_central_setting',
            'value' => 'old_value',
            'type' => 'string',
            'group' => 'general',
            'visibility' => 'public',
            'is_tenant_owned' => false,
            'source' => 'codebasehub',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/settings' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 101,
                        'key' => 'booking_enabled',
                        'value' => true,
                        'type' => 'boolean',
                        'group' => 'features',
                        'visibility' => 'public',
                    ],
                    [
                        'id' => 102,
                        'key' => 'vocabot_internal_feature',
                        'value' => 'overwritten-attempt',
                        'type' => 'string',
                        'group' => 'tenant',
                        'visibility' => 'public',
                    ],
                    [
                        'id' => 103,
                        'key' => 'db_password',
                        'value' => 'super-secret-db-pass',
                        'type' => 'string',
                        'group' => 'system',
                        'visibility' => 'private',
                    ],
                    [
                        'id' => 104,
                        'key' => 'stripe_api_token',
                        'value' => 'sk_live_should_never_sync',
                        'type' => 'string',
                        'group' => 'billing',
                        'visibility' => 'public',
                    ],
                ],
            ], 200),
        ]);

        $manager = app(CodeBaseHubSyncManager::class);
        $manager->syncSettings();
        $manager->syncSettings(); // Second run tests idempotency

        $this->assertSame(2, Setting::where('central_website_id', $this->websiteId)->count());

        $booking = Setting::where('central_website_id', $this->websiteId)->where('key', 'booking_enabled')->first();
        $this->assertNotNull($booking);
        $this->assertTrue($booking->typedValue());

        $tenantSetting = Setting::where('central_website_id', $this->websiteId)->where('key', 'vocabot_internal_feature')->first();
        $this->assertSame('enabled', $tenantSetting->value);
        $this->assertSame('local', $tenantSetting->source);

        $this->assertDatabaseMissing('settings', ['key' => 'db_password']);
        $this->assertDatabaseMissing('settings', ['key' => 'stripe_api_token']);
        $this->assertDatabaseMissing('settings', ['key' => 'removed_central_setting']);
    }

    // =========================================================================
    // 3. Media Synchronization Tests
    // =========================================================================

    public function test_media_sync_avoids_duplicates_updates_changed_media_and_handles_missing_assets(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();

        Http::fake([
            $this->baseUrl.'/api/v1/media' => Http::sequence()
                ->push([
                    'success' => true,
                    'data' => [
                        [
                            'id' => 501,
                            'file_name' => 'hero-voice.png',
                            'original_name' => 'hero-voice.png',
                            'mime_type' => 'image/png',
                            'url' => $this->baseUrl.'/storage/media/hero-voice.png',
                            'alt_text' => 'Vocabot Hero Diagram',
                            'caption' => 'Live voice call routing',
                            'checksum' => 'hash-v1',
                        ],
                        [
                            'id' => 502,
                            'file_name' => 'missing-file.png',
                            'original_name' => 'missing-file.png',
                            'mime_type' => 'image/png',
                            'url' => $this->baseUrl.'/storage/media/missing-file.png',
                            'alt_text' => 'Missing asset',
                            'checksum' => 'hash-missing',
                        ],
                    ],
                ], 200)
                ->push([
                    'success' => true,
                    'data' => [
                        [
                            'id' => 501,
                            'file_name' => 'hero-voice-v2.png',
                            'original_name' => 'hero-voice-v2.png',
                            'mime_type' => 'image/png',
                            'url' => $this->baseUrl.'/storage/media/hero-voice-v2.png',
                            'alt_text' => 'Vocabot Hero Diagram Updated',
                            'caption' => 'Updated caption',
                            'checksum' => 'hash-v2',
                        ],
                    ],
                ], 200),
            $this->baseUrl.'/storage/media/hero-voice.png' => Http::response('png-v1', 200, ['Content-Type' => 'image/png']),
            $this->baseUrl.'/storage/media/missing-file.png' => Http::response('Not Found', 404),
            $this->baseUrl.'/storage/media/hero-voice-v2.png' => Http::response('png-v2', 200, ['Content-Type' => 'image/png']),
        ]);

        $manager = app(CodeBaseHubSyncManager::class);
        $manager->syncMedia();

        $asset = MediaAsset::where('central_website_id', $this->websiteId)
            ->where('central_media_id', 501)
            ->first();

        $this->assertNotNull($asset);
        $this->assertSame('Vocabot Hero Diagram', $asset->alt_text);
        $this->assertNotNull($asset->local_path);
        Storage::disk('public')->assertExists($asset->local_path);
        $this->assertStringContainsString($asset->local_path, $asset->public_url);

        // Missing remote asset fails safely without throwing and keeps remote_url fallback
        $missing = MediaAsset::where('central_website_id', $this->websiteId)
            ->where('central_media_id', 502)
            ->first();
        $this->assertNotNull($missing);
        $this->assertNull($missing->local_path);
        $this->assertSame($this->baseUrl.'/storage/media/missing-file.png', $missing->public_url);

        // Second sync updates existing record without duplicating
        $manager->syncMedia();
        $this->assertSame(1, MediaAsset::where('central_website_id', $this->websiteId)->where('central_media_id', 501)->count());
        $asset->refresh();
        $this->assertSame('Vocabot Hero Diagram Updated', $asset->alt_text);
        $this->assertSame('hash-v2', $asset->checksum);
    }

    // =========================================================================
    // 4. Page & Section Synchronization + Multi-Tenant Isolation Tests
    // =========================================================================

    public function test_page_sync_maps_by_central_page_id_isolates_websites_and_protects_drafts_and_deletions(): void
    {
        Http::preventStrayRequests();

        // Pre-existing page from another central website (ID 99) with the same '/about' slug
        $otherWebsitePage = Page::create([
            'central_website_id' => 99,
            'central_page_id' => 10,
            'title' => 'Other Tenant About',
            'slug' => 'about',
            'status' => 'published',
            'is_homepage' => false,
            'source' => 'codebasehub',
        ]);

        // Pre-existing local page for website 7 that will be updated via central_page_id even when slug changes
        Page::create([
            'central_website_id' => $this->websiteId,
            'central_page_id' => 202,
            'title' => 'Old About Title',
            'slug' => 'old-about',
            'status' => 'published',
            'is_homepage' => false,
            'source' => 'codebasehub',
        ]);

        // Pre-existing synced page that is deleted on central
        Page::create([
            'central_website_id' => $this->websiteId,
            'central_page_id' => 999,
            'title' => 'Removed Promo',
            'slug' => 'removed-promo',
            'status' => 'published',
            'is_homepage' => false,
            'source' => 'codebasehub',
        ]);

        Http::fake([
            $this->baseUrl.'/api/v1/pages' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 201,
                        'title' => 'Vocabot Dynamic Home',
                        'slug' => 'home',
                        'is_homepage' => true,
                        'status' => 'published',
                        'seo_title' => 'Vocabot | Central Homepage SEO',
                        'seo_description' => 'Central homepage meta description.',
                        'canonical_url' => 'https://vocabot.ai/',
                        'robots' => 'index, follow',
                        'og_title' => 'Vocabot OG Title',
                        'og_description' => 'Vocabot OG Desc',
                        'sections' => [
                            [
                                'id' => 1002,
                                'section_name' => 'faq',
                                'section_type' => 'faq',
                                'sort_order' => 2,
                                'is_visible' => true,
                                'content' => [
                                    'heading' => 'Central FAQ',
                                    'items' => [['question' => 'Does sync work?', 'answer' => 'Yes!']],
                                ],
                            ],
                            [
                                'id' => 1001,
                                'section_name' => 'hero',
                                'section_type' => 'hero',
                                'sort_order' => 1,
                                'is_visible' => true,
                                'content' => [
                                    'heading' => 'Synced <span class="gradient-text">Hero</span><script>bad()</script>',
                                    'subheading' => 'Rendered in Vocabot hero view.',
                                ],
                            ],
                            [
                                'id' => 1003,
                                'section_name' => 'hidden-cta',
                                'section_type' => 'cta',
                                'sort_order' => 3,
                                'is_visible' => false,
                                'content' => [
                                    'heading' => 'Secret Hidden CTA',
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 202,
                        'title' => 'About Vocabot',
                        'slug' => 'about',
                        'is_homepage' => false,
                        'status' => 'published',
                        'seo_title' => 'About Vocabot | AI Receptionist',
                        'seo_description' => 'About Vocabot description.',
                        'sections' => [
                            [
                                'id' => 2001,
                                'section_name' => 'about',
                                'section_type' => 'about',
                                'sort_order' => 1,
                                'is_visible' => true,
                                'content' => ['heading' => 'Our Mission', 'body' => 'Never miss a call.'],
                            ],
                        ],
                    ],
                    [
                        'id' => 203,
                        'title' => 'Unpublished Draft',
                        'slug' => 'secret-draft',
                        'is_homepage' => false,
                        'status' => 'draft',
                        'sections' => [],
                    ],
                ],
            ], 200),
        ]);

        app(CodeBaseHubSyncManager::class)->syncPages();

        // Other tenant's '/about' page is untouched
        $otherWebsitePage->refresh();
        $this->assertSame('Other Tenant About', $otherWebsitePage->title);

        // Matched by central_page_id=202 and slug updated without creating a duplicate
        $this->assertSame(1, Page::where('central_website_id', $this->websiteId)->where('central_page_id', 202)->count());
        $aboutPage = Page::where('central_website_id', $this->websiteId)->where('central_page_id', 202)->first();
        $this->assertSame('about', $aboutPage->slug);

        // Deleted page on central is soft-deleted locally and inaccessible
        $this->assertSoftDeleted('pages', ['central_website_id' => $this->websiteId, 'central_page_id' => 999]);
        $this->get('/removed-promo')->assertNotFound();

        // Draft page is inaccessible publicly
        $this->get('/secret-draft')->assertNotFound();

        // Homepage resolves via central is_homepage=true, renders ordered visible sections, escapes/sanitizes XSS, sets SEO tags
        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertViewIs('pages.dynamic');
        $homeResponse->assertSee('Vocabot | Central Homepage SEO', false);
        $homeResponse->assertSee('Central homepage meta description.', false);
        $homeResponse->assertSee('Rendered in Vocabot hero view.', false);
        $homeResponse->assertSee('Does sync work?', false);
        $homeResponse->assertDontSee('Secret Hidden CTA', false);
        $homeResponse->assertDontSee('<script>bad()</script>', false);

        // Verify section ordering (hero sort_order=1 before faq sort_order=2)
        $html = $homeResponse->getContent();
        $this->assertLessThan(strpos($html, 'Central FAQ'), strpos($html, 'Rendered in Vocabot hero view.'));

        // Published /about page resolves and renders
        $aboutResponse = $this->get('/about');
        $aboutResponse->assertOk();
        $aboutResponse->assertSee('Our Mission', false);
        $aboutResponse->assertDontSee('Other Tenant About', false);
    }

    // =========================================================================
    // 5. Frontend Section Rendering & Route Safety Tests
    // =========================================================================

    public function test_all_13_codebasehub_section_types_and_unsupported_sections_render_safely(): void
    {
        $types = [
            'header',
            'hero',
            'about',
            'services',
            'features',
            'testimonials',
            'pricing',
            'faq',
            'cta',
            'contact',
            'gallery',
            'text',
            'footer',
            'completely_unknown_type',
        ];

        $page = Page::create([
            'central_website_id' => $this->websiteId,
            'central_page_id' => 301,
            'title' => 'All Sections Showcase',
            'slug' => 'showcase-all',
            'status' => 'published',
            'is_homepage' => false,
            'source' => 'codebasehub',
        ]);

        foreach ($types as $index => $type) {
            PageSection::create([
                'page_id' => $page->id,
                'central_website_id' => $this->websiteId,
                'central_section_id' => 3000 + $index,
                'section_name' => $type,
                'section_type' => $type,
                'sort_order' => $index + 1,
                'is_visible' => true,
                'content' => [
                    'heading' => 'Section '.strtoupper($type),
                    'subheading' => 'Subtitle for '.$type,
                    'body' => 'Body for '.$type,
                    'view' => '../../malicious.blade.php',
                ],
                'source' => 'codebasehub',
            ]);
        }

        // Verify SectionRenderer never resolves arbitrary view names from content
        $renderer = app(SectionRenderer::class);
        $this->assertSame('sections.default', $renderer->resolveViewName([
            'section_name' => '../../etc/passwd',
            'section_type' => 'unknown_type',
        ]));

        $response = $this->get('/showcase-all');
        $response->assertOk();
        $response->assertSee('class="navbar"', false);
        $response->assertSee('class="footer"', false);

        foreach ($types as $type) {
            $response->assertSee('Section '.strtoupper($type), false);
        }
    }

    public function test_reserved_vocabot_application_routes_cannot_be_overridden_by_cms_pages(): void
    {
        Page::create([
            'central_website_id' => $this->websiteId,
            'central_page_id' => 401,
            'title' => 'Hijacked Contact',
            'slug' => 'contact',
            'status' => 'published',
            'source' => 'codebasehub',
        ]);

        $response = $this->get('/contact');
        $response->assertOk();
        $response->assertViewIs('pages.contact');
        $response->assertSee('id="contactForm"', false);

        foreach (['admin', 'dashboard', 'login', 'register'] as $index => $reservedSlug) {
            Page::create([
                'central_website_id' => $this->websiteId,
                'central_page_id' => 410 + $index,
                'title' => 'Hijacked '.$reservedSlug,
                'slug' => $reservedSlug,
                'status' => 'published',
                'source' => 'codebasehub',
            ]);

            $this->get('/'.$reservedSlug)->assertNotFound();
        }
    }

    public function test_existing_vocabot_pages_redirects_api_and_draft_homepage_protection_work(): void
    {
        foreach (['/', '/product', '/how-it-works', '/solutions', '/integrations', '/contact', '/policy'] as $route) {
            $this->get($route)->assertOk();
        }

        $this->get('/vocabot')->assertStatus(301)->assertRedirect('/');
        $this->get('/sectors')->assertStatus(301)->assertRedirect('/solutions');
        $this->get('/policies')->assertStatus(301)->assertRedirect('/policy');
        $this->get('/privacy-policy')->assertStatus(301)->assertRedirect('/policy');

        $this->getJson('/api/pages')
            ->assertOk()
            ->assertJson(['success' => true]);

        Page::create([
            'central_website_id' => $this->websiteId,
            'central_page_id' => 450,
            'title' => 'Draft Homepage',
            'slug' => 'home',
            'is_homepage' => true,
            'status' => 'draft',
            'source' => 'codebasehub',
        ]);

        $this->get('/')->assertNotFound();
    }

    // =========================================================================
    // 6. Partial Failures, Idempotency, Cache Invalidation, Push Sync, Command & Admin
    // =========================================================================

    public function test_sync_handles_partial_failures_and_preserves_existing_data(): void
    {
        Page::create([
            'central_website_id' => $this->websiteId,
            'central_page_id' => 501,
            'title' => 'Existing Preserved Page',
            'slug' => 'preserved',
            'status' => 'published',
            'source' => 'codebasehub',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/site' => Http::response(['success' => true, 'data' => ['name' => 'Vocabot']], 200),
            $this->baseUrl.'/api/v1/theme' => Http::response(['message' => 'Internal Error'], 500),
            $this->baseUrl.'/api/v1/settings' => Http::response(['success' => true, 'data' => []], 200),
            $this->baseUrl.'/api/v1/media' => Http::response(['success' => true, 'data' => []], 200),
            $this->baseUrl.'/api/v1/pages' => Http::response(['message' => 'Gateway Timeout'], 504),
        ]);

        $log = app(CodeBaseHubSyncManager::class)->syncAll();

        $this->assertSame('partial', $log->status);
        $this->assertDatabaseHas('pages', [
            'central_website_id' => $this->websiteId,
            'central_page_id' => 501,
            'title' => 'Existing Preserved Page',
        ]);
        $this->assertStringNotContainsString($this->token, (string) $log->error_message);
    }

    public function test_cache_invalidation_only_clears_target_website_caches(): void
    {
        $cacheService = app(CacheInvalidationService::class);

        Cache::put($cacheService->pageKey($this->websiteId, 'about'), ['title' => 'V7 About'], 300);
        Cache::put($cacheService->pageKey(99, 'about'), ['title' => 'V99 About'], 300);
        Cache::put('unrelated_vocabot_cache_key', 'keep-me', 300);

        $cacheService->rememberPageIndex($this->websiteId, 'about');
        $cacheService->invalidateWebsite($this->websiteId);

        $this->assertNull(Cache::get($cacheService->pageKey($this->websiteId, 'about')));
        $this->assertSame(['title' => 'V99 About'], Cache::get($cacheService->pageKey(99, 'about')));
        $this->assertSame('keep-me', Cache::get('unrelated_vocabot_cache_key'));
    }

    public function test_tenant_to_central_push_sync_authenticates_validates_and_prevents_loops(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/websites/'.$this->websiteId.'/sync-page' => Http::response([
                'success' => true,
                'message' => 'Page synced.',
            ], 200),
        ]);

        $page = Page::create([
            'central_website_id' => $this->websiteId,
            'central_page_id' => 601,
            'title' => 'Updated Locally',
            'slug' => 'updated-locally',
            'seo_title' => 'Updated SEO Title',
            'seo_description' => 'Updated SEO Desc',
            'status' => 'published',
            'source' => 'codebasehub',
            'local_modified_at' => now(),
        ]);

        $pushService = app(PagePushService::class);
        $pushed = $pushService->pushPage($page);

        $this->assertTrue($pushed);
        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->url() === $this->baseUrl.'/api/websites/'.$this->websiteId.'/sync-page'
                && $request->hasHeader('Authorization', 'Bearer '.$this->token)
                && ($body['central_page_id'] ?? null) === 601
                && ($body['seo_title'] ?? null) === 'Updated SEO Title'
                && ! array_key_exists('api_token', $body);
        });

        // Calling push again without new local modifications must NOT trigger another HTTP call (loop prevention)
        $pushedAgain = $pushService->pushPage($page->fresh());
        $this->assertFalse($pushedAgain);
        Http::assertSentCount(1);
    }

    public function test_artisan_sync_command_executes_full_sync(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/site' => Http::response(['success' => true, 'data' => ['name' => 'Vocabot']], 200),
            $this->baseUrl.'/api/v1/theme' => Http::response(['success' => true, 'data' => ['primary_color' => '#673AB7']], 200),
            $this->baseUrl.'/api/v1/settings' => Http::response(['success' => true, 'data' => []], 200),
            $this->baseUrl.'/api/v1/media' => Http::response(['success' => true, 'data' => []], 200),
            $this->baseUrl.'/api/v1/pages' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $this->artisan('codebasehub:sync')
            ->assertExitCode(0);

        $this->assertDatabaseHas('codebasehub_sync_logs', [
            'central_website_id' => $this->websiteId,
            'direction' => 'pull',
            'status' => 'success',
        ]);
    }

    public function test_admin_integration_status_requires_authentication_hides_secrets_and_triggers_sync(): void
    {
        $this->get('/admin/codebasehub')->assertStatus(401);

        $user = User::factory()->create();

        CodeBaseHubSyncLog::create([
            'central_website_id' => $this->websiteId,
            'direction' => 'pull',
            'scope' => 'full',
            'status' => 'success',
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/admin/codebasehub');
        $response->assertOk();
        $response->assertSee((string) $this->websiteId);
        $response->assertSee('success');
        $response->assertDontSee($this->token);

        Http::preventStrayRequests();
        Http::fake([
            $this->baseUrl.'/api/v1/site' => Http::response(['success' => true, 'data' => ['name' => 'Vocabot']], 200),
            $this->baseUrl.'/api/v1/theme' => Http::response(['success' => true, 'data' => ['primary_color' => '#673AB7']], 200),
            $this->baseUrl.'/api/v1/settings' => Http::response(['success' => true, 'data' => []], 200),
            $this->baseUrl.'/api/v1/media' => Http::response(['success' => true, 'data' => []], 200),
            $this->baseUrl.'/api/v1/pages' => Http::response(['success' => true, 'data' => []], 200),
        ]);

        $syncResponse = $this->actingAs($user)->post('/admin/codebasehub/sync');
        $syncResponse->assertRedirect('/admin/codebasehub');
    }
}

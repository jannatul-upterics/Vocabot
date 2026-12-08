<?php

namespace Tests\Feature;

use App\Services\CodeBaseHub\PageSyncService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use LazilyRefreshDatabase;

    private int $websiteId = 7;

    private array $fakeHomepageData = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'codebasehub.enabled' => true,
            'codebasehub.website_id' => $this->websiteId,
            'codebasehub.cache_ttl' => 0,
        ]);

        $this->fakeHomepageData = [
            'id' => 1,
            'title' => 'Vocabot Home',
            'slug' => 'home',
            'is_homepage' => true,
            'status' => 1,
            'content' => null,
            'meta_title' => 'Vocabot | AI Voice Receptionist',
            'meta_description' => 'Answer every call, 24/7.',
            'canonical_url' => '/',
            'og_image' => null,
            'sections' => [
                [
                    'id' => 1,
                    'section_name' => 'hero',
                    'section_type' => 'hero',
                    'content' => ['heading' => 'Never Miss a Call'],
                    'sort_order' => 1,
                ],
            ],
            'metadata' => [
                'meta_title' => 'Vocabot | AI Voice Receptionist',
                'meta_description' => 'Answer every call, 24/7.',
                'canonical_url' => '/',
                'og_image' => null,
            ],
        ];
    }

    public function test_homepage_renders_dynamic_view_when_synced_page_exists(): void
    {
        app(PageSyncService::class)->syncSinglePage($this->websiteId, $this->fakeHomepageData);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('pages.dynamic');
        $response->assertViewHas('pageTitle', 'Vocabot | AI Voice Receptionist');
        $response->assertViewHas('metaDescription', 'Answer every call, 24/7.');
    }

    public function test_homepage_falls_back_to_static_view_when_unsynced(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('pages.index');
    }

    public function test_product_page_renders_dynamic_view_when_synced_page_exists(): void
    {
        $productData = $this->fakeHomepageData;
        $productData['id'] = 2;
        $productData['is_homepage'] = false;
        $productData['slug'] = 'product';
        $productData['title'] = 'Product';

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $productData);

        $response = $this->get('/product');

        $response->assertOk();
        $response->assertViewIs('pages.dynamic');
    }

    public function test_product_page_falls_back_to_static_blade_when_unsynced(): void
    {
        $response = $this->get('/product');

        $response->assertOk();
        $response->assertViewIs('pages.product');
    }

    public function test_how_it_works_falls_back_to_static_blade_when_unsynced(): void
    {
        $response = $this->get('/how-it-works');

        $response->assertOk();
        $response->assertViewIs('pages.how-it-works');
    }

    public function test_unknown_slug_returns_404_when_unsynced_and_no_static_view(): void
    {
        $this->get('/this-route-does-not-exist-at-all')->assertNotFound();
    }

    public function test_contact_route_is_still_served_by_contact_controller(): void
    {
        $response = $this->get('/contact');

        $response->assertOk();
        $response->assertViewIs('pages.contact');
    }

    public function test_vocabot_redirect_points_to_homepage(): void
    {
        $this->get('/vocabot')->assertRedirect('/');
    }

    public function test_sectors_redirect_points_to_solutions(): void
    {
        $this->get('/sectors')->assertRedirect('/solutions');
    }

    public function test_policies_redirect_points_to_policy(): void
    {
        $this->get('/policies')->assertRedirect('/policy');
    }
}

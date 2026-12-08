<?php

namespace Tests\Feature;

use App\Services\CodeBaseHub\CodeBaseHubSyncManager;
use App\Services\CodeBaseHub\PageSyncService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VocabotDynamicPageRenderingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private string $baseUrl = 'https://central.codebasehub.test';

    private int $websiteId = 7;

    private array $baseHomepageData;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'codebasehub.enabled' => true,
            'codebasehub.base_url' => $this->baseUrl,
            'codebasehub.website_id' => $this->websiteId,
            'codebasehub.website_domain' => 'vocabot.ai',
            'codebasehub.api_token' => 'test-token',
            'codebasehub.cache_ttl' => 0,
            'codebasehub.download_media' => false,
        ]);

        $this->baseHomepageData = [
            'id' => 1,
            'title' => 'Vocabot | 24/7 AI Voice Receptionist',
            'slug' => 'home',
            'page_type' => 'landing',
            'is_homepage' => true,
            'status' => 1,
            'content' => 'Base homepage description',
            'meta_title' => 'Vocabot | 24/7 AI Voice Receptionist for Business',
            'meta_description' => 'Never miss another business call with Vocabot AI.',
            'canonical_url' => '/',
            'og_image' => 'images/logo2.webp',
            'sections' => [
                [
                    'id' => 10,
                    'section_name' => 'hero',
                    'section_type' => 'hero',
                    'sort_order' => 1,
                    'content' => [
                        'eyebrow' => 'AI Voice Agents • Available 24/7',
                        'heading' => 'Turn Every Call Into an Opportunity.',
                        'subheading' => 'Vocabot is the 24/7 AI voice receptionist.',
                        'primary_cta_text' => 'Book a Free Demo',
                        'primary_cta_url' => '#contact',
                    ],
                ],
                [
                    'id' => 20,
                    'section_name' => 'faq',
                    'section_type' => 'faq',
                    'sort_order' => 2,
                    'content' => [
                        'heading' => 'Frequently Asked Questions',
                        'items' => [
                            [
                                'question' => 'What can Vocabot do?',
                                'answer' => 'Vocabot answers calls 24/7.',
                            ],
                        ],
                    ],
                ],
            ],
            'metadata' => [
                'meta_title' => 'Vocabot | 24/7 AI Voice Receptionist for Business',
                'meta_description' => 'Never miss another business call with Vocabot AI.',
                'canonical_url' => '/',
                'og_image' => 'images/logo2.webp',
            ],
        ];
    }

    public function test_homepage_loads_dynamically_from_codebasehub_data(): void
    {
        app(PageSyncService::class)->syncSinglePage($this->websiteId, $this->baseHomepageData);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('pages.dynamic');
        $response->assertSee('Turn Every Call Into an Opportunity.', false);
        $response->assertSee('What can Vocabot do?', false);
        $response->assertSee('Vocabot | 24/7 AI Voice Receptionist for Business', false);
    }

    public function test_individual_page_resolves_by_slug_and_populates_seo_metadata(): void
    {
        $productPage = $this->baseHomepageData;
        $productPage['id'] = 2;
        $productPage['is_homepage'] = false;
        $productPage['slug'] = 'product';
        $productPage['title'] = 'Product Platform';
        $productPage['meta_title'] = 'Custom Product SEO Title';
        $productPage['meta_description'] = 'Custom Product Meta Description for Search Engines';
        $productPage['canonical_url'] = '/product';
        $productPage['metadata']['meta_title'] = 'Custom Product SEO Title';
        $productPage['metadata']['meta_description'] = 'Custom Product Meta Description for Search Engines';

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $productPage);

        $response = $this->get('/product');

        $response->assertOk();
        $response->assertViewIs('pages.dynamic');
        $response->assertSee('Custom Product SEO Title', false);
        $response->assertSee('Custom Product Meta Description for Search Engines', false);
    }

    public function test_admin_created_page_becomes_accessible_dynamically(): void
    {
        $newPageData = [
            'id' => 99,
            'title' => 'Enterprise Pricing',
            'slug' => 'pricing',
            'page_type' => 'standard',
            'is_homepage' => false,
            'status' => 1,
            'content' => 'Full enterprise pricing breakdown.',
            'meta_title' => 'Pricing Plans | Vocabot',
            'meta_description' => 'Explore flexible plans for high call volume businesses.',
            'canonical_url' => '/pricing',
            'og_image' => 'images/logo2.webp',
            'sections' => [
                [
                    'id' => 991,
                    'section_name' => 'pricing-table',
                    'section_type' => 'features',
                    'sort_order' => 1,
                    'content' => [
                        'heading' => 'Simple, Transparent Pricing',
                        'subheading' => 'No hidden charges. Scale as you grow.',
                    ],
                ],
            ],
            'metadata' => [
                'meta_title' => 'Pricing Plans | Vocabot',
                'meta_description' => 'Explore flexible plans for high call volume businesses.',
                'canonical_url' => '/pricing',
                'og_image' => 'images/logo2.webp',
            ],
        ];

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $newPageData);

        $response = $this->get('/pricing');

        $response->assertOk();
        $response->assertSee('Simple, Transparent Pricing', false);
        $response->assertSee('Pricing Plans | Vocabot', false);
    }

    public function test_admin_edited_page_content_reflects_immediately(): void
    {
        $editedPage = $this->baseHomepageData;
        $editedPage['title'] = 'Newly Updated Vocabot Title';
        $editedPage['meta_title'] = 'Newly Updated Vocabot Title';
        $editedPage['metadata']['meta_title'] = 'Newly Updated Vocabot Title';

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $editedPage);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Newly Updated Vocabot Title', false);
    }

    public function test_admin_added_section_appears_in_page_output(): void
    {
        $pageWithNewSection = $this->baseHomepageData;
        $pageWithNewSection['sections'][] = [
            'id' => 30,
            'section_name' => 'special-announcement',
            'section_type' => 'banner',
            'sort_order' => 3,
            'content' => [
                'heading' => 'Exciting New AI Voice 2.0 Update Released',
                'subheading' => 'Sub-second conversational response times now available.',
            ],
        ];

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $pageWithNewSection);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Exciting New AI Voice 2.0 Update Released', false);
    }

    public function test_admin_edited_section_content_appears(): void
    {
        $pageWithEditedSection = $this->baseHomepageData;
        $pageWithEditedSection['sections'][0]['content']['heading'] = 'Custom Edited Hero Headline From Admin';

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $pageWithEditedSection);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Custom Edited Hero Headline From Admin', false);
    }

    public function test_admin_deleted_section_disappears_from_page(): void
    {
        $sync = app(PageSyncService::class);
        $sync->syncSinglePage($this->websiteId, $this->baseHomepageData);

        $pageWithDeletedSection = $this->baseHomepageData;
        unset($pageWithDeletedSection['sections'][1]);
        $pageWithDeletedSection['sections'] = array_values($pageWithDeletedSection['sections']);

        $sync->syncSinglePage($this->websiteId, $pageWithDeletedSection);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('What can Vocabot do?', false);
    }

    public function test_admin_reordered_sections_render_in_new_order(): void
    {
        $reorderedPage = $this->baseHomepageData;
        $reorderedPage['sections'][0]['sort_order'] = 2;
        $reorderedPage['sections'][1]['sort_order'] = 1;

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $reorderedPage);

        $response = $this->get('/');

        $response->assertOk();
        $content = $response->getContent();

        $faqPos = strpos($content, 'Frequently Asked Questions');
        $heroPos = strpos($content, 'Turn Every Call Into an Opportunity.');

        $this->assertNotFalse($faqPos);
        $this->assertNotFalse($heroPos);
        $this->assertLessThan($heroPos, $faqPos, 'FAQ section should appear before Hero section when reordered.');
    }

    public function test_published_page_is_accessible(): void
    {
        $publishedPage = $this->baseHomepageData;
        $publishedPage['id'] = 3;
        $publishedPage['is_homepage'] = false;
        $publishedPage['slug'] = 'how-it-works';

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $publishedPage);

        $response = $this->get('/how-it-works');

        $response->assertOk();
    }

    public function test_unpublished_page_returns_404_not_found(): void
    {
        $draftPage = $this->baseHomepageData;
        $draftPage['id'] = 4;
        $draftPage['is_homepage'] = false;
        $draftPage['slug'] = 'draft-feature';
        $draftPage['status'] = 0;

        app(PageSyncService::class)->syncSinglePage($this->websiteId, $draftPage);

        $response = $this->get('/draft-feature');

        $response->assertNotFound();
    }

    public function test_deleted_page_returns_404_not_found(): void
    {
        Http::fake([
            $this->baseUrl.'/api/v1/pages' => Http::sequence()
                ->push(['success' => true, 'data' => [array_merge($this->baseHomepageData, ['id' => 5, 'is_homepage' => false, 'slug' => 'deleted-campaign'])]], 200)
                ->push(['success' => true, 'data' => []], 200),
        ]);

        $manager = app(CodeBaseHubSyncManager::class);
        $manager->syncPages();
        $this->get('/deleted-campaign')->assertOk();

        $manager->syncPages();
        $this->get('/deleted-campaign')->assertNotFound();
    }
}

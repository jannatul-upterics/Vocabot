<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Services\PageSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TwoWayPageSyncTest extends TestCase
{
    use RefreshDatabase;

    protected string $cbhDbPath;

    protected function migrateFreshUsing(): array
    {
        return [
            '--path' => base_path('database/migrations'),
            '--realpath' => true,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $testDir = storage_path('framework/testing');
        if (! File::exists($testDir)) {
            File::makeDirectory($testDir, 0755, true);
        }

        $this->cbhDbPath = "{$testDir}/cbh_test.sqlite";
        if (File::exists($this->cbhDbPath)) {
            File::delete($this->cbhDbPath);
        }
        touch($this->cbhDbPath);

        // Configure the 'codebasehub' database connection to use test sqlite file
        config([
            'database.connections.codebasehub' => [
                'driver' => 'sqlite',
                'database' => $this->cbhDbPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('codebasehub');

        // Create CodeBaseHub schema on test sqlite
        Schema::connection('codebasehub')->create('websites', function ($table) {
            $table->bigIncrements('id');
            $table->string('website_name');
            $table->string('domain')->nullable();
            $table->string('provider')->default('cloud');
            $table->unsignedTinyInteger('status')->default(1);
            $table->string('provisioning_status')->default('provisioned');
            $table->timestamps();
        });

        Schema::connection('codebasehub')->create('pages', function ($table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('website_id')->index();
            $table->unsignedBigInteger('tenant_page_id')->nullable()->index();
            $table->string('title');
            $table->string('slug');
            $table->string('page_type')->default('standard');
            $table->boolean('is_homepage')->default(false);
            $table->unsignedTinyInteger('status')->default(1);
            $table->longText('content')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('og_image')->nullable();
            $table->string('sync_hash', 64)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_indexable')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('codebasehub')->create('page_sections', function ($table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('page_id')->index();
            $table->string('section_name');
            $table->string('section_type');
            $table->json('content')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::connection('codebasehub')->create('metadata', function ($table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('website_id')->index();
            $table->unsignedBigInteger('page_id')->nullable()->index();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('robots')->default('index, follow');
            $table->string('og_image')->nullable();
            $table->timestamps();
        });

        // Insert Vocabot website record in CodeBaseHub
        DB::connection('codebasehub')->table('websites')->insert([
            'id' => 1,
            'website_name' => 'Vocabot',
            'domain' => 'vocabots.com',
            'provider' => 'cloud',
            'status' => 1,
            'provisioning_status' => 'provisioned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('codebasehub');
        if (File::exists($this->cbhDbPath)) {
            File::delete($this->cbhDbPath);
        }

        parent::tearDown();
    }

    /**
     * Test 1: Active pages render dynamically with proper title and metadata.
     */
    public function test_active_pages_render_dynamically_from_database(): void
    {
        Page::create([
            'title' => 'Product Overview',
            'slug' => 'product',
            'page_type' => 'static',
            'status' => 1,
            'meta_title' => 'Custom Vocabot Product Title',
            'meta_description' => 'Custom dynamic meta description for product page.',
        ]);

        $response = $this->get('/product');
        $response->assertStatus(200);
        $response->assertSee('Custom Vocabot Product Title');
        $response->assertSee('Custom dynamic meta description for product page.');
    }

    /**
     * Test 2: Newly created dynamic page (without pre-existing static view) renders seamlessly.
     */
    public function test_newly_created_dynamic_page_renders_with_styling_and_sections(): void
    {
        Page::create([
            'title' => 'Enterprise Voice Solutions',
            'slug' => 'enterprise-solutions',
            'page_type' => 'standard',
            'status' => 1,
            'content' => 'High-scale custom deployments for global enterprises.',
            'meta_title' => 'Enterprise Solutions | Vocabot',
            'sections_data' => [
                [
                    'section_name' => 'cta',
                    'section_type' => 'cta',
                    'content' => [
                        'heading' => 'Request Enterprise Trial',
                        'button_text' => 'Contact Enterprise Sales',
                        'button_url' => '/contact',
                    ],
                ],
            ],
        ]);

        $response = $this->get('/enterprise-solutions');
        $response->assertStatus(200);
        $response->assertSee('Enterprise Voice Solutions');
        $response->assertSee('High-scale custom deployments for global enterprises.');
        $response->assertSee('Request Enterprise Trial');
        $response->assertSee('Contact Enterprise Sales');
    }

    /**
     * Test 3: Deleted page returns 404 on frontend.
     */
    public function test_deleted_or_disabled_page_returns_404(): void
    {
        $page = Page::create([
            'title' => 'Temporary Beta',
            'slug' => 'beta-landing',
            'status' => 1,
        ]);

        $this->get('/beta-landing')->assertStatus(200);

        // Delete page
        $page->delete();

        $this->get('/beta-landing')->assertStatus(404);
    }

    /**
     * Test 4: Creating a page directly in Vocabot synchronizes to CodeBaseHub.
     */
    public function test_create_page_in_vocabot_syncs_to_codebasehub(): void
    {
        $payload = [
            'title' => 'Vocabot Direct AI Careers',
            'slug' => 'careers',
            'content' => 'Join our AI voice engineering team.',
            'meta_title' => 'Careers at Vocabot',
            'meta_description' => 'Build the future of voice automation.',
            'status' => 1,
        ];

        $response = $this->postJson('/api/pages', $payload);
        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        // Verify page exists in CodeBaseHub database
        $cbhPage = DB::connection('codebasehub')->table('pages')->where('slug', 'careers')->first();
        $this->assertNotNull($cbhPage);
        $this->assertEquals('Vocabot Direct AI Careers', $cbhPage->title);
        $this->assertEquals('Join our AI voice engineering team.', $cbhPage->content);
        $this->assertEquals('Careers at Vocabot', $cbhPage->meta_title);
    }

    /**
     * Test 5: Editing a page directly in Vocabot synchronizes to CodeBaseHub.
     */
    public function test_edit_page_in_vocabot_syncs_to_codebasehub(): void
    {
        $page = Page::create([
            'title' => 'Integrations Hub',
            'slug' => 'integrations',
            'content' => 'Old integrations text.',
            'status' => 1,
        ]);

        // Update via API
        $response = $this->putJson('/api/pages/integrations', [
            'title' => 'Vocabot 100+ Live Integrations',
            'content' => 'Connect POS, calendar, Twilio, and Stripe directly.',
            'meta_title' => 'Integrations Catalog 2026',
        ]);

        $response->assertStatus(200);

        // Verify CodeBaseHub updated
        $cbhPage = DB::connection('codebasehub')->table('pages')->where('slug', 'integrations')->first();
        $this->assertNotNull($cbhPage);
        $this->assertEquals('Vocabot 100+ Live Integrations', $cbhPage->title);
        $this->assertEquals('Connect POS, calendar, Twilio, and Stripe directly.', $cbhPage->content);
        $this->assertEquals('Integrations Catalog 2026', $cbhPage->meta_title);
    }

    /**
     * Test 6: Deleting a page directly in Vocabot removes it from CodeBaseHub.
     */
    public function test_delete_page_in_vocabot_removes_from_codebasehub(): void
    {
        $page = Page::create([
            'title' => 'Obsolete Page',
            'slug' => 'obsolete',
            'status' => 1,
        ]);

        // Verify created in CodeBaseHub
        $this->assertTrue(DB::connection('codebasehub')->table('pages')->where('slug', 'obsolete')->exists());

        // Delete via API
        $response = $this->deleteJson('/api/pages/obsolete');
        $response->assertStatus(200);

        // Verify soft-deleted from CodeBaseHub (not active)
        $this->assertFalse(DB::connection('codebasehub')->table('pages')->where('slug', 'obsolete')->whereNull('deleted_at')->exists());
        $this->assertTrue(DB::connection('codebasehub')->table('pages')->where('slug', 'obsolete')->whereNotNull('deleted_at')->exists());
    }

    /**
     * Test 7: Loop prevention and pullFromCodeBaseHub.
     */
    public function test_loop_prevention_and_pull_sync(): void
    {
        // Insert a page in CodeBaseHub
        $cbhId = DB::connection('codebasehub')->table('pages')->insertGetId([
            'website_id' => 1,
            'title' => 'Security & Compliance',
            'slug' => 'security',
            'content' => 'SOC2 and HIPAA compliance information.',
            'meta_title' => 'Security | Vocabot',
            'meta_description' => 'Enterprise grade data privacy.',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Pull into Vocabot
        $syncService = app(PageSyncService::class);
        $result = $syncService->pullFromCodeBaseHub();

        $this->assertEquals(1, $result['synced']);
        $this->assertDatabaseHas('pages', [
            'slug' => 'security',
            'title' => 'Security & Compliance',
            'central_page_id' => $cbhId,
        ]);

        // Verify no infinite loop occurred
        $this->assertFalse(PageSyncService::isSyncing());
    }

    /**
     * Test 8: Soft-deleted page returns 404 on frontend and cannot fallback to static/cached content.
     */
    public function test_soft_deleted_page_returns_404_on_frontend_and_restores(): void
    {
        $websiteId = DB::connection('codebasehub')->table('websites')->first()->id;

        $pageId = DB::connection('codebasehub')->table('pages')->insertGetId([
            'website_id' => $websiteId,
            'title' => 'Custom Landing',
            'slug' => 'custom-landing',
            'page_type' => 'standard',
            'content' => 'Dynamic custom landing page content.',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        // 1. Page is active: returns 200
        $response = $this->get('/custom-landing');
        $response->assertStatus(200);

        // 2. Page is soft-deleted in CodeBaseHub: returns 404 immediately
        DB::connection('codebasehub')->table('pages')->where('id', $pageId)->update([
            'deleted_at' => now(),
        ]);

        $deletedResponse = $this->get('/custom-landing');
        $deletedResponse->assertStatus(404);

        // 3. Page is restored in CodeBaseHub: becomes accessible again without recreation
        DB::connection('codebasehub')->table('pages')->where('id', $pageId)->update([
            'deleted_at' => null,
        ]);

        $restoredResponse = $this->get('/custom-landing');
        $restoredResponse->assertStatus(200);
    }
}

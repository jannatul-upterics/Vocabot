<?php

namespace Tests\Feature;

use App\Services\CodeBaseHubApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CodeBaseHubApiServiceTest extends TestCase
{
    private function makeService(): CodeBaseHubApiService
    {
        config([
            'codebasehub.enabled' => true,
            'codebasehub.base_url' => 'http://127.0.0.1:8000',
            'codebasehub.website_id' => 7,
            'codebasehub.website_domain' => 'vocabot.ai',
            'codebasehub.api_token' => 'test-token',
            'codebasehub.sync_timeout' => 5,
            'codebasehub.retry_times' => 0,
        ]);

        return new CodeBaseHubApiService;
    }

    public function test_get_homepage_returns_page_data_on_success(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages/homepage' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 1,
                    'title' => 'Vocabot Home',
                    'slug' => 'home',
                    'is_homepage' => true,
                    'sections' => [],
                    'metadata' => ['meta_title' => 'Vocabot | AI Voice Receptionist'],
                ],
            ], 200),
        ]);

        $result = $this->makeService()->getHomepage();

        $this->assertIsArray($result);
        $this->assertSame('home', $result['slug']);
        $this->assertTrue($result['is_homepage']);
    }

    public function test_get_homepage_returns_null_on_404(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages/homepage' => Http::response(['success' => false, 'message' => 'Not found'], 404),
        ]);

        $result = $this->makeService()->getHomepage();

        $this->assertNull($result);
    }

    public function test_get_homepage_returns_null_on_connection_failure(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages/homepage' => function () {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $result = $this->makeService()->getHomepage();

        $this->assertNull($result);
    }

    public function test_get_homepage_returns_null_when_success_is_false(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages/homepage' => Http::response([
                'success' => false,
                'message' => 'Website not found',
            ], 200),
        ]);

        $result = $this->makeService()->getHomepage();

        $this->assertNull($result);
    }

    public function test_get_page_returns_page_data_for_valid_slug(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages/product' => Http::response([
                'success' => true,
                'data' => [
                    'id' => 2,
                    'title' => 'Product',
                    'slug' => 'product',
                    'sections' => [
                        ['section_name' => 'hero', 'content' => ['heading' => 'AI Voice']],
                    ],
                    'metadata' => ['meta_title' => 'Product | Vocabot'],
                ],
            ], 200),
        ]);

        $result = $this->makeService()->getPage('product');

        $this->assertIsArray($result);
        $this->assertSame('product', $result['slug']);
        $this->assertCount(1, $result['sections']);
    }

    public function test_get_page_returns_null_for_nonexistent_slug(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages/nonexistent' => Http::response(['success' => false], 404),
        ]);

        $result = $this->makeService()->getPage('nonexistent');

        $this->assertNull($result);
    }

    public function test_list_pages_returns_array_of_pages(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => 1, 'slug' => 'home'],
                    ['id' => 2, 'slug' => 'product'],
                ],
            ], 200),
        ]);

        $result = $this->makeService()->listPages();

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function test_request_sends_x_website_domain_header(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/api/v1/pages/homepage' => Http::response(['success' => true, 'data' => ['slug' => 'home']], 200),
        ]);

        $this->makeService()->getHomepage();

        Http::assertSent(function ($request) {
            return $request->hasHeader('X-Website-Domain', 'vocabot.ai');
        });
    }
}

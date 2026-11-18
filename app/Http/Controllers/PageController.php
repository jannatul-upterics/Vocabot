<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\PageSection;
use App\Services\PageSyncService;
use App\Services\TenantResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PageController extends Controller
{
    /**
     * Dynamically render a page by slug or homepage.
     */
    public function renderPage(Request $request, ?string $slug = null): Response
    {
        $isHome = $slug === null || $slug === '' || $slug === 'home';

        // Check if the requested page is soft-deleted in central CodeBaseHub or local tenant DB
        $isDeleted = false;
        try {
            $websiteId = app(TenantResolver::class)->getWebsiteId();
            $deletedQuery = DB::connection('codebasehub')->table('pages')
                ->where('website_id', $websiteId);

            if ($isHome) {
                $deletedQuery->where(function ($q) {
                    $q->where('is_homepage', 1)->orWhere('slug', 'home');
                });
            } else {
                $deletedQuery->where('slug', $slug);
            }

            if (Schema::connection('codebasehub')->hasColumn('pages', 'deleted_at')) {
                $isDeleted = (clone $deletedQuery)->whereNotNull('deleted_at')->exists();
            }
        } catch (Throwable) {
            try {
                $localDeletedQuery = Page::onlyTrashed();
                if ($isHome) {
                    $isDeleted = $localDeletedQuery->where(function ($q) {
                        $q->where('is_homepage', true)->orWhere('slug', 'home');
                    })->exists();
                } else {
                    $isDeleted = $localDeletedQuery->where('slug', $slug)->exists();
                }
            } catch (Throwable) {
                $isDeleted = false;
            }
        }

        // Immediately return 404 for deleted pages without displaying cached or static fallback
        if ($isDeleted) {
            abort(404, 'Page not found');
        }

        // 1. Primary: Retrieve dynamically from central CodeBaseHub database (single source of truth)
        $page = $this->resolveFromCodeBaseHub($isHome, $slug);

        // 2. Fallback: Check local database only if CodeBaseHub is unavailable (e.g. offline testing)
        if (! $page) {
            try {
                $localDeletedQuery = Page::onlyTrashed();
                if ($isHome) {
                    $isLocalDeleted = $localDeletedQuery->where(function ($q) {
                        $q->where('is_homepage', true)->orWhere('slug', 'home');
                    })->exists();
                } else {
                    $isLocalDeleted = $localDeletedQuery->where('slug', $slug)->exists();
                }

                if ($isLocalDeleted) {
                    abort(404, 'Page not found');
                }

                $query = Page::query()->with(['sections', 'metadata']);
                if ($isHome) {
                    $page = $query->where(function ($q) {
                        $q->where('is_homepage', true)->orWhere('slug', 'home');
                    })->orderByDesc('is_homepage')->first();
                } else {
                    $page = $query->where('slug', $slug)->first();
                }
            } catch (Throwable) {
                $page = null;
            }
        }

        // If page is found in database but is inactive/draft, return 404
        if ($page && (int) $page->status !== 1) {
            abort(404, 'Page not found');
        }

        // If page is not found in database:
        if (! $page) {
            // For core static pages when DB has not been seeded, render static template
            if ($isHome && (View::exists('pages.index') || View::exists('welcome'))) {
                $viewName = View::exists('pages.index') ? 'pages.index' : 'welcome';

                return response()->view($viewName, [
                    'page' => null,
                    'pageTitle' => 'Vocabot | 24/7 AI Voice Receptionist for Inbound Calls & Bookings',
                    'metaDescription' => 'Vocabot is an AI voice receptionist that answers business phone calls 24/7.',
                    'canonicalUrl' => url('/'),
                    'ogImage' => null,
                    'pageSections' => [],
                ]);
            }

            if ($slug === 'contact' && View::exists('pages.contact')) {
                return response()->view('pages.contact', [
                    'page' => null,
                    'pageTitle' => 'Contact Us | Vocabot AI Receptionist',
                    'metaDescription' => 'Get in touch with the Vocabot team to request a demo, discuss custom integrations, or get support.',
                    'canonicalUrl' => url('/contact'),
                    'ogImage' => null,
                    'pageSections' => [],
                ]);
            }

            if ($slug !== null && View::exists("pages.{$slug}")) {
                $staticTitles = [
                    'product' => 'Vocabot Platform | AI Voice Receptionist & Automation Engine',
                    'how-it-works' => 'How Vocabot Works | AI Voice Receptionist Workflow',
                    'solutions' => 'AI Voice Solutions | Restaurant & Business Call Automation',
                    'integrations' => 'Integrations | Vocabot Connects Your Business Tools',
                    'policy' => 'Privacy Policy & Terms of Service | Vocabot',
                ];

                return response()->view("pages.{$slug}", [
                    'page' => null,
                    'pageTitle' => $staticTitles[$slug] ?? ucwords(str_replace('-', ' ', $slug)).' | Vocabot',
                    'metaDescription' => '',
                    'canonicalUrl' => url('/'.$slug),
                    'ogImage' => null,
                    'pageSections' => [],
                ]);
            }

            abort(404, 'Page not found');
        }

        // 3. Resolve view
        $viewName = null;
        if ($isHome) {
            $viewName = View::exists('pages.index') ? 'pages.index' : 'welcome';
        } elseif ($slug === 'contact' && View::exists('pages.contact')) {
            $viewName = 'pages.contact';
        } elseif ($slug === 'policy' && View::exists('pages.policy')) {
            $viewName = 'pages.policy';
        } elseif (View::exists("pages.{$slug}")) {
            $viewName = "pages.{$slug}";
        } else {
            $viewName = 'pages.dynamic';
        }

        // 4. Resolve sections from page_sections relation or sections_data fallback
        $sections = [];
        if ($page->relationLoaded('sections') && $page->sections->isNotEmpty()) {
            $sections = $page->sections->where('status', 1)->map(function ($section) {
                $content = $section->content;
                if (is_string($content)) {
                    $decoded = json_decode($content, true);
                    $content = is_array($decoded) ? $decoded : ['body' => $content];
                }

                return [
                    'id' => $section->id,
                    'section_name' => $section->section_name,
                    'section_type' => $section->section_type,
                    'content' => $content,
                    'sort_order' => $section->sort_order,
                    'status' => $section->status,
                ];
            })->values()->toArray();
        }

        if (empty($sections) && ! empty($page->sections_data)) {
            $raw = is_array($page->sections_data)
                ? $page->sections_data
                : (json_decode($page->sections_data, true) ?: []);

            foreach ($raw as $sec) {
                if (isset($sec['status']) && (int) $sec['status'] === 0) {
                    continue;
                }
                $c = $sec['content'] ?? [];
                if (is_string($c)) {
                    $dec = json_decode($c, true);
                    $c = is_array($dec) ? $dec : ['body' => $c];
                }
                $sections[] = [
                    'id' => $sec['id'] ?? null,
                    'section_name' => $sec['section_name'] ?? '',
                    'section_type' => $sec['section_type'] ?? '',
                    'content' => $c,
                    'sort_order' => $sec['sort_order'] ?? 0,
                    'status' => $sec['status'] ?? 1,
                ];
            }
        }

        $pageTitle = $page->meta_title ?: ($page->metadata?->meta_title ?: $page->title);
        $metaDescription = $page->meta_description ?: ($page->metadata?->meta_description ?: '');
        $canonicalUrl = $page->canonical_url ?: ($page->metadata?->canonical_url ?: url('/'.($isHome ? '' : $slug)));

        return response()->view($viewName, [
            'page' => $page,
            'pageTitle' => $pageTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => $canonicalUrl,
            'ogImage' => $page->og_image,
            'pageSections' => $sections,
        ]);
    }

    /**
     * Fallback resolution of page and sections from central CodeBaseHub database.
     */
    public function resolveFromCodeBaseHub(bool $isHome, ?string $slug): ?Page
    {
        try {
            $websiteId = app(TenantResolver::class)->getWebsiteId();
            $query = DB::connection('codebasehub')->table('pages')
                ->where('website_id', $websiteId);

            if (Schema::connection('codebasehub')->hasColumn('pages', 'deleted_at')) {
                $query->whereNull('deleted_at');
            }

            if ($isHome) {
                $record = $query->where(function ($q) {
                    $q->where('is_homepage', 1)->orWhere('slug', 'home');
                })
                    ->orderByDesc('is_homepage')
                    ->orderBy('sort_order')
                    ->first();
            } else {
                $record = $query->where('slug', $slug)->first();
            }

            if (! $record) {
                return null;
            }

            $page = new Page((array) $record);
            $page->exists = true;

            // Load sections from codebasehub.page_sections
            $sections = DB::connection('codebasehub')->table('page_sections')
                ->where('page_id', $record->id)
                ->where('status', 1)
                ->orderBy('sort_order')
                ->get()
                ->map(function ($s) {
                    $content = $s->content;
                    if (is_string($content)) {
                        $decoded = json_decode($content, true);
                        $content = is_array($decoded) ? $decoded : ['body' => $content];
                    }
                    $model = new PageSection((array) $s);
                    $model->content = $content;
                    $model->exists = true;

                    return $model;
                });

            $page->setRelation('sections', $sections);

            // Load metadata from codebasehub.metadata
            $meta = DB::connection('codebasehub')->table('metadata')
                ->where('website_id', $websiteId)
                ->where('page_id', $record->id)
                ->first();

            if (! $meta) {
                $meta = DB::connection('codebasehub')->table('metadata')
                    ->where('page_id', $record->id)
                    ->first();
            }

            if ($meta) {
                $metaModel = new PageMetadata((array) $meta);
                $metaModel->exists = true;
                $page->setRelation('metadata', $metaModel);
            }

            return $page;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * API: List all pages in Vocabot.
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $query = Page::query()->orderByDesc('is_homepage')->orderBy('sort_order');

        if ($request->has('status')) {
            $query->where('status', (int) $request->query('status'));
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    /**
     * API: Create a new page directly in Vocabot.
     * Automatically triggers PageObserver to synchronize with CodeBaseHub.
     */
    public function apiStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:pages,slug',
            'page_type' => 'nullable|string|max:50',
            'is_homepage' => 'nullable|boolean',
            'status' => 'nullable|integer|in:0,1',
            'content' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'canonical_url' => 'nullable|string|max:255',
            'og_image' => 'nullable|string|max:255',
            'sections_data' => 'nullable|array',
            'sort_order' => 'nullable|integer',
        ]);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['title']);

        // Check uniqueness if generated
        $origSlug = $slug;
        $counter = 1;
        while (Page::where('slug', $slug)->exists()) {
            $slug = "{$origSlug}-{$counter}";
            $counter++;
        }

        $isHomepage = ! empty($validated['is_homepage']);

        if ($isHomepage) {
            Page::where('is_homepage', true)->update(['is_homepage' => false]);
        }

        $page = Page::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'page_type' => $validated['page_type'] ?? 'standard',
            'is_homepage' => $isHomepage,
            'status' => isset($validated['status']) ? (int) $validated['status'] : 1,
            'content' => $validated['content'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'og_image' => $validated['og_image'] ?? null,
            'sections_data' => $validated['sections_data'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Page '{$page->title}' created directly in Vocabot and synchronized to CodeBaseHub.",
            'data' => $page->fresh(),
        ], 201);
    }

    /**
     * API: Get a single page by ID or slug.
     */
    public function apiShow(string $idOrSlug): JsonResponse
    {
        $page = is_numeric($idOrSlug)
            ? Page::find((int) $idOrSlug)
            : Page::where('slug', $idOrSlug)->first();

        if (! $page) {
            return response()->json(['success' => false, 'message' => 'Page not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $page,
        ]);
    }

    /**
     * API: Update an existing page directly in Vocabot.
     * Automatically triggers PageObserver to synchronize with CodeBaseHub.
     */
    public function apiUpdate(Request $request, string $idOrSlug): JsonResponse
    {
        $page = is_numeric($idOrSlug)
            ? Page::find((int) $idOrSlug)
            : Page::where('slug', $idOrSlug)->first();

        if (! $page) {
            return response()->json(['success' => false, 'message' => 'Page not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255|unique:pages,slug,'.$page->id,
            'page_type' => 'nullable|string|max:50',
            'is_homepage' => 'nullable|boolean',
            'status' => 'nullable|integer|in:0,1',
            'content' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'canonical_url' => 'nullable|string|max:255',
            'og_image' => 'nullable|string|max:255',
            'sections_data' => 'nullable|array',
            'sort_order' => 'nullable|integer',
        ]);

        if (isset($validated['is_homepage']) && $validated['is_homepage'] && ! $page->is_homepage) {
            Page::where('id', '!=', $page->id)->where('is_homepage', true)->update(['is_homepage' => false]);
        }

        $page->update($validated);

        return response()->json([
            'success' => true,
            'message' => "Page '{$page->title}' updated directly in Vocabot and synchronized to CodeBaseHub.",
            'data' => $page->fresh(),
        ]);
    }

    /**
     * API: Delete an existing page directly in Vocabot.
     * Automatically triggers PageObserver to delete from CodeBaseHub.
     */
    public function apiDestroy(string $idOrSlug): JsonResponse
    {
        $page = is_numeric($idOrSlug)
            ? Page::find((int) $idOrSlug)
            : Page::where('slug', $idOrSlug)->first();

        if (! $page) {
            return response()->json(['success' => false, 'message' => 'Page not found'], 404);
        }

        $title = $page->title;
        $page->delete();

        return response()->json([
            'success' => true,
            'message' => "Page '{$title}' deleted from Vocabot and removed from CodeBaseHub.",
        ]);
    }

    /**
     * Webhook / Incoming Sync Endpoint from CodeBaseHub.
     */
    public function apiSync(Request $request): JsonResponse
    {
        $syncService = app(PageSyncService::class);
        $result = $syncService->pullFromCodeBaseHub();

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }
}

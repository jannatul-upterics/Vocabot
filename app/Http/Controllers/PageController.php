<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\PageMetadata;
use App\Models\PageSection;
use App\Services\CodeBaseHub\CacheInvalidationService;
use App\Services\CodeBaseHub\PageResolver;
use App\Services\CodeBaseHub\SectionRenderer;
use App\Services\PageSyncService;
use App\Services\TenantResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class PageController extends Controller
{
    public function __construct(
        protected PageResolver $pageResolver,
        protected SectionRenderer $sectionRenderer,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Render the homepage from synced CodeBaseHub pages or fall back to static Vocabot homepage.
     */
    public function homepage(): View|Response
    {
        $resolved = $this->pageResolver->resolveHomepage();

        if ($resolved['status'] === 'found' && is_array($resolved['page'])) {
            return $this->renderDynamic($resolved['page']);
        }

        if ($resolved['status'] === 'not_found') {
            abort(404, 'Homepage not found or unpublished.');
        }

        if ($this->isDeletedInLegacySources(true, null)) {
            abort(404, 'Page not found');
        }

        $legacyPage = $this->resolveLegacyPage(true, null);

        if ($legacyPage !== null) {
            if (! $legacyPage->isPublished()) {
                abort(404, 'Page not found');
            }

            $viewName = ViewFacade::exists('pages.index') ? 'pages.index' : 'welcome';

            return response()->view($viewName, $this->buildLegacyViewData($legacyPage, true, null));
        }

        return response()->view('pages.index');
    }

    /**
     * Render a named page by slug from synced CodeBaseHub pages or static Vocabot views.
     */
    public function show(string $slug): View|Response
    {
        $normalizedSlug = ltrim(trim($slug), '/');
        $reservedSlugs = array_map('strtolower', (array) config('codebasehub.reserved_slugs', []));

        if (in_array(strtolower($normalizedSlug), $reservedSlugs, true)) {
            abort(404);
        }

        $resolved = $this->pageResolver->resolveBySlug($normalizedSlug);

        if ($resolved['status'] === 'found' && is_array($resolved['page'])) {
            return $this->renderDynamic($resolved['page']);
        }

        if ($resolved['status'] === 'not_found') {
            abort(404, 'Page not found or unpublished.');
        }

        if ($this->isDeletedInLegacySources(false, $normalizedSlug)) {
            abort(404, 'Page not found');
        }

        $legacyPage = $this->resolveLegacyPage(false, $normalizedSlug);

        if ($legacyPage !== null) {
            if (! $legacyPage->isPublished()) {
                abort(404, 'Page not found');
            }

            if (ViewFacade::exists("pages.{$normalizedSlug}")) {
                return response()->view(
                    "pages.{$normalizedSlug}",
                    $this->buildLegacyViewData($legacyPage, false, $normalizedSlug)
                );
            }

            return $this->renderDynamic($this->serializeLegacyPage($legacyPage));
        }

        $staticView = 'pages.'.str_replace('-', '_', $normalizedSlug);
        if (view()->exists($staticView)) {
            return response()->view($staticView);
        }

        $slugView = 'pages.'.$normalizedSlug;
        if (view()->exists($slugView)) {
            return response()->view($slugView);
        }

        abort(404);
    }

    /**
     * Legacy entrypoint preserved for compatibility with existing callers.
     */
    public function renderPage(Request $request, ?string $slug = null): View|Response
    {
        if ($slug === null || $slug === '' || $slug === 'home') {
            return $this->homepage();
        }

        return $this->show($slug);
    }

    /**
     * Build a view response using Vocabot's dynamic layout and allowlisted section adapters.
     *
     * @param  array<string, mixed>  $pageData
     */
    protected function renderDynamic(array $pageData): View
    {
        $websiteId = (int) ($pageData['central_website_id'] ?? config('codebasehub.website_id', 0));
        $slug = (string) ($pageData['slug'] ?? '');
        $pageKey = ($pageData['is_homepage'] ?? false) || $slug === 'home' || $slug === '' ? 'home' : $slug;

        $preparedSections = [];
        foreach ((array) ($pageData['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }
            if (array_key_exists('is_visible', $section) && ! $section['is_visible']) {
                continue;
            }
            if (array_key_exists('status', $section) && (int) $section['status'] === 0) {
                continue;
            }

            $preparedSections[] = [
                'raw' => $section,
                'view' => $this->sectionRenderer->resolveViewName($section, $pageKey),
                'content' => $this->sectionRenderer->prepareContent($section, $websiteId),
            ];
        }

        $metadata = is_array($pageData['metadata'] ?? null) ? $pageData['metadata'] : [];

        return view('pages.dynamic', [
            'pageData' => $pageData,
            'preparedSections' => $preparedSections,
            'pageTitle' => $metadata['meta_title'] ?? $pageData['title'] ?? '',
            'metaDescription' => $metadata['meta_description'] ?? '',
            'canonicalUrl' => $metadata['canonical_url'] ?? '',
            'robotsDirective' => $metadata['robots'] ?? '',
            'ogTitle' => $metadata['og_title'] ?? '',
            'ogDescription' => $metadata['og_description'] ?? '',
            'ogImage' => $metadata['og_image'] ?? '',
        ]);
    }

    /**
     * Check whether the requested page has been soft-deleted in legacy central or local storage.
     */
    protected function isDeletedInLegacySources(bool $isHome, ?string $slug): bool
    {
        try {
            $websiteId = app(TenantResolver::class)->getWebsiteId();
            $deletedQuery = DB::connection('codebasehub')->table('pages')
                ->where('website_id', $websiteId);

            if ($isHome) {
                $deletedQuery->where(function ($q): void {
                    $q->where('is_homepage', 1)->orWhere('slug', 'home');
                });
            } else {
                $deletedQuery->where('slug', $slug);
            }

            if (Schema::connection('codebasehub')->hasColumn('pages', 'deleted_at')) {
                if ((clone $deletedQuery)->whereNotNull('deleted_at')->exists()) {
                    return true;
                }
            }
        } catch (Throwable) {
            // Central DB connection unavailable; check local legacy records below
        }

        try {
            $localDeletedQuery = Page::onlyTrashed()
                ->where(function ($q): void {
                    $q->where('central_website_id', 0)->orWhereNull('central_website_id');
                });

            if ($isHome) {
                return $localDeletedQuery->where(function ($q): void {
                    $q->where('is_homepage', true)->orWhere('slug', 'home');
                })->exists();
            }

            return $localDeletedQuery->where('slug', $slug)->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve a legacy page from the central CodeBaseHub DB connection or local unscoped pages.
     */
    protected function resolveLegacyPage(bool $isHome, ?string $slug): ?Page
    {
        $page = $this->resolveFromCodeBaseHub($isHome, $slug);

        if ($page !== null) {
            return $page;
        }

        try {
            $query = Page::query()
                ->with(['sections', 'metadata'])
                ->where(function ($q): void {
                    $q->where('central_website_id', 0)->orWhereNull('central_website_id');
                });

            if ($isHome) {
                return $query->where(function ($q): void {
                    $q->where('is_homepage', true)->orWhere('slug', 'home');
                })->orderByDesc('is_homepage')->first();
            }

            return $query->where('slug', $slug)->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Build view data compatible with static Vocabot Blade templates for legacy pages.
     *
     * @return array<string, mixed>
     */
    protected function buildLegacyViewData(Page $page, bool $isHome, ?string $slug): array
    {
        $serialized = $this->serializeLegacyPage($page);

        return [
            'page' => $page,
            'pageTitle' => $serialized['metadata']['meta_title'] ?: $page->title,
            'metaDescription' => $serialized['metadata']['meta_description'] ?: '',
            'canonicalUrl' => $serialized['metadata']['canonical_url'] ?: url('/'.($isHome ? '' : $slug)),
            'ogImage' => $serialized['metadata']['og_image'] ?: $page->og_image,
            'pageSections' => $serialized['sections'],
        ];
    }

    /**
     * Serialize a legacy Page model into the dynamic view array contract.
     *
     * @return array<string, mixed>
     */
    protected function serializeLegacyPage(Page $page): array
    {
        $sections = [];

        if ($page->relationLoaded('sections') && $page->sections->isNotEmpty()) {
            $sections = $page->sections
                ->filter(fn ($section): bool => (bool) ($section->is_visible ?? true) && (int) ($section->status ?? 1) === 1)
                ->map(function ($section): array {
                    $content = $section->content;
                    if (is_string($content)) {
                        $decoded = json_decode($content, true);
                        $content = is_array($decoded) ? $decoded : ['body' => $content];
                    }

                    return [
                        'id' => $section->id,
                        'section_name' => $section->section_name,
                        'section_type' => $section->section_type,
                        'content' => is_array($content) ? $content : [],
                        'sort_order' => (int) ($section->sort_order ?? 0),
                        'is_visible' => true,
                        'status' => 1,
                    ];
                })->values()->all();
        }

        if ($sections === [] && ! empty($page->sections_data)) {
            $raw = is_array($page->sections_data)
                ? $page->sections_data
                : (json_decode((string) $page->sections_data, true) ?: []);

            foreach ($raw as $sec) {
                if (! is_array($sec)) {
                    continue;
                }
                if (isset($sec['status']) && (int) $sec['status'] === 0) {
                    continue;
                }
                if (array_key_exists('is_visible', $sec) && ! $sec['is_visible']) {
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
                    'content' => is_array($c) ? $c : [],
                    'sort_order' => (int) ($sec['sort_order'] ?? 0),
                    'is_visible' => true,
                    'status' => 1,
                ];
            }

            usort($sections, static fn (array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
        }

        $legacyMeta = $page->relationLoaded('metadata') ? $page->getRelation('metadata') : null;
        $metaTitle = $page->seo_title ?: ($page->meta_title ?: ($legacyMeta?->meta_title ?: $page->title));
        $metaDescription = $page->seo_description ?: ($page->meta_description ?: ($legacyMeta?->meta_description ?: ''));
        $canonicalUrl = $page->canonical_url ?: ($legacyMeta?->canonical_url ?: '');
        $ogImage = $page->og_image ?: ($legacyMeta?->og_image ?: '');

        return [
            'id' => $page->id,
            'central_website_id' => (int) ($page->central_website_id ?? 0),
            'central_page_id' => $page->central_page_id,
            'title' => $page->title,
            'slug' => $page->slug,
            'description' => $page->description,
            'content' => $page->content,
            'page_type' => $page->page_type,
            'template' => $page->template ?: $page->template_slug,
            'is_homepage' => (bool) $page->is_homepage,
            'status' => $page->status,
            'sections' => $sections,
            'metadata' => [
                'meta_title' => $metaTitle,
                'meta_description' => $metaDescription,
                'canonical_url' => $canonicalUrl,
                'robots' => $page->robots ?: ($legacyMeta?->robots ?: ''),
                'og_title' => $page->og_title ?: $metaTitle,
                'og_description' => $page->og_description ?: $metaDescription,
                'og_image' => $ogImage,
            ],
        ];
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
                $record = $query->where(function ($q): void {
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
                ->map(function ($s): PageSection {
                    $content = $s->content;
                    if (is_string($content)) {
                        $decoded = json_decode($content, true);
                        $content = is_array($decoded) ? $decoded : ['body' => $content];
                    }
                    $model = new PageSection((array) $s);
                    $model->content = $content;
                    $model->is_visible = ((int) ($s->status ?? 1)) === 1;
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
            $query->where('status', $request->query('status'));
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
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
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('pages', 'slug')->where('central_website_id', 0),
            ],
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
        while (Page::where('central_website_id', 0)->where('slug', $slug)->exists()) {
            $slug = "{$origSlug}-{$counter}";
            $counter++;
        }

        $isHomepage = ! empty($validated['is_homepage']);

        if ($isHomepage) {
            Page::where('central_website_id', 0)->where('is_homepage', true)->update(['is_homepage' => false]);
        }

        $page = Page::create([
            'central_website_id' => 0,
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
            'source' => 'local',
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
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('pages', 'slug')
                    ->where('central_website_id', (int) ($page->central_website_id ?? 0))
                    ->ignore($page->id),
            ],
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
            Page::where('id', '!=', $page->id)
                ->where('central_website_id', (int) ($page->central_website_id ?? 0))
                ->where('is_homepage', true)
                ->update(['is_homepage' => false]);
        }

        $page->update($validated);

        if ((int) $page->central_website_id > 0) {
            $this->cacheInvalidation->invalidateWebsite((int) $page->central_website_id, 'pages');
        }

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
        $websiteId = (int) ($page->central_website_id ?? 0);
        $page->delete();

        if ($websiteId > 0) {
            $this->cacheInvalidation->invalidateWebsite($websiteId, 'pages');
        }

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

        $websiteId = (int) config('codebasehub.website_id', 0);
        if ($websiteId > 0) {
            $this->cacheInvalidation->invalidateWebsite($websiteId, 'pages');
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }
}

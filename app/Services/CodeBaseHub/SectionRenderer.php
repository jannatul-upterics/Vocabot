<?php

namespace App\Services\CodeBaseHub;

class SectionRenderer
{
    /**
     * Explicit allowlist mapping CodeBaseHub section types and names to Vocabot Blade views.
     * Arbitrary view names supplied by external API payloads are never resolved.
     *
     * @var array<string, string>
     */
    protected const ALLOWLIST_BY_KEY = [
        // 13 Standard CodeBaseHub Section Types
        'header' => 'sections.header',
        'hero' => 'sections.home.hero',
        'about' => 'sections.about',
        'services' => 'sections.services',
        'features' => 'sections.features',
        'testimonials' => 'sections.testimonials',
        'pricing' => 'sections.pricing',
        'faq' => 'sections.faq',
        'cta' => 'sections.cta',
        'contact' => 'sections.contact',
        'gallery' => 'sections.gallery',
        'text' => 'sections.text',
        'footer' => 'sections.footer',

        // Vocabot Home Sections
        'trust-strip' => 'sections.home.trust-strip',
        'problem' => 'sections.home.problem',
        'product' => 'sections.home.product',
        'how-it-works' => 'sections.home.how-it-works',
        'steps' => 'sections.steps',
        'demo' => 'sections.home.demo',
        'showcase' => 'sections.home.showcase',
        'sectors' => 'sections.home.sectors',
        'dashboard' => 'sections.home.dashboard',
        'integrations' => 'sections.home.integrations',
        'roi' => 'sections.home.roi',

        // Vocabot Product Sections
        'marquee' => 'sections.product.marquee',
        'command' => 'sections.product.command',
        'solutions' => 'sections.product.solutions',
        'conversation' => 'sections.product.conversation',
        'workflow' => 'sections.product.workflow',
        'value' => 'sections.product.value',
    ];

    /**
     * Page-specific overrides within the explicit allowlist.
     *
     * @var array<string, array<string, string>>
     */
    protected const PAGE_SCOPED_ALLOWLIST = [
        'home' => [
            'faq' => 'sections.home.faq',
            'contact' => 'sections.home.contact',
            'hero' => 'sections.home.hero',
        ],
        'product' => [
            'hero' => 'sections.product.hero',
            'contact' => 'sections.product.contact',
            'solutions' => 'sections.product.solutions',
            'workflow' => 'sections.product.workflow',
        ],
    ];

    public function __construct(
        protected HtmlSanitizer $sanitizer,
        protected MediaSyncService $mediaSync,
    ) {}

    /**
     * Resolve a strictly allowlisted Blade view name for a section.
     *
     * @param  array<string, mixed>  $section
     */
    public function resolveViewName(array $section, string $pageKey = ''): string
    {
        $name = strtolower(trim((string) ($section['section_name'] ?? '')));
        $type = strtolower(trim((string) ($section['section_type'] ?? '')));

        if ($pageKey !== '' && isset(self::PAGE_SCOPED_ALLOWLIST[$pageKey])) {
            if ($name !== '' && isset(self::PAGE_SCOPED_ALLOWLIST[$pageKey][$name])) {
                $candidate = self::PAGE_SCOPED_ALLOWLIST[$pageKey][$name];
                if (view()->exists($candidate)) {
                    return $candidate;
                }
            }

            if ($type !== '' && isset(self::PAGE_SCOPED_ALLOWLIST[$pageKey][$type])) {
                $candidate = self::PAGE_SCOPED_ALLOWLIST[$pageKey][$type];
                if (view()->exists($candidate)) {
                    return $candidate;
                }
            }
        }

        if ($name !== '' && isset(self::ALLOWLIST_BY_KEY[$name]) && view()->exists(self::ALLOWLIST_BY_KEY[$name])) {
            return self::ALLOWLIST_BY_KEY[$name];
        }

        if ($type !== '' && isset(self::ALLOWLIST_BY_KEY[$type]) && view()->exists(self::ALLOWLIST_BY_KEY[$type])) {
            return self::ALLOWLIST_BY_KEY[$type];
        }

        return 'sections.default';
    }

    /**
     * Prepare and sanitize section content before passing to Blade views.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    public function prepareContent(array $section, int $websiteId): array
    {
        $raw = $section['content'] ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : ['body' => $raw];
        }

        if (! is_array($raw)) {
            return [];
        }

        $prepared = $raw;

        foreach (['heading', 'title', 'rich_body', 'html'] as $richKey) {
            if (isset($prepared[$richKey]) && is_string($prepared[$richKey])) {
                $prepared[$richKey] = $this->sanitizer->sanitizeHtml($prepared[$richKey]);
            }
        }

        foreach (['cta_url', 'primary_cta_url', 'secondary_cta_url', 'button_url'] as $urlKey) {
            if (isset($prepared[$urlKey]) && is_string($prepared[$urlKey])) {
                $prepared[$urlKey] = $this->sanitizer->sanitizeUrl($prepared[$urlKey]);
            }
        }

        foreach (['image', 'background_image', 'image_url'] as $imgKey) {
            if (! empty($prepared[$imgKey])) {
                $imgVal = is_array($prepared[$imgKey])
                    ? ($prepared[$imgKey]['url'] ?? $prepared[$imgKey]['remote_url'] ?? null)
                    : (string) $prepared[$imgKey];

                if (is_string($imgVal) && $imgVal !== '') {
                    $resolved = $this->mediaSync->resolvePublicUrl($websiteId, $imgVal);
                    $prepared[$imgKey] = $resolved ?? $this->sanitizer->sanitizeUrl($imgVal, '');
                }
            }
        }

        return $prepared;
    }
}

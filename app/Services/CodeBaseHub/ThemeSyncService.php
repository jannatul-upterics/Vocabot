<?php

namespace App\Services\CodeBaseHub;

use App\Models\ThemeSetting;
use Illuminate\Support\Facades\DB;

class ThemeSyncService
{
    public function __construct(
        protected CodeBaseHubClient $client,
        protected MediaSyncService $mediaSync,
        protected HtmlSanitizer $sanitizer,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Fetch and synchronize theme configuration from CodeBaseHub.
     */
    public function sync(?int $websiteId = null): ThemeSetting
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        if ($resolvedWebsiteId <= 0) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub website ID is not configured.');
        }

        $payload = $this->client->getTheme();
        $theme = is_array($payload['theme'] ?? null) ? array_merge($payload, $payload['theme']) : $payload;
        $colors = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];
        $typography = is_array($theme['typography'] ?? null) ? $theme['typography'] : [];

        $backgroundImageUrl = $theme['background_image_url']
            ?? $theme['background_image']
            ?? null;

        if (is_array($backgroundImageUrl)) {
            $backgroundImageUrl = $backgroundImageUrl['url'] ?? $backgroundImageUrl['remote_url'] ?? null;
        }

        if (is_string($backgroundImageUrl) && trim($backgroundImageUrl) !== '') {
            $asset = $this->mediaSync->syncFromMixed($resolvedWebsiteId, $backgroundImageUrl, 'theme_background');
            if ($asset !== null) {
                $backgroundImageUrl = $asset->remote_url;
            }
        } else {
            $backgroundImageUrl = null;
        }

        $buttonConfig = array_filter([
            'style' => $theme['button_style'] ?? ($theme['buttons']['style'] ?? null),
            'radius' => $theme['button_radius'] ?? ($theme['buttons']['radius'] ?? null),
            'size' => $theme['button_size'] ?? ($theme['buttons']['size'] ?? null),
            'primary_bg' => $theme['button_primary_bg'] ?? ($theme['buttons']['primary_bg'] ?? null),
            'primary_text' => $theme['button_primary_text'] ?? ($theme['buttons']['primary_text'] ?? null),
            'secondary_bg' => $theme['button_secondary_bg'] ?? ($theme['buttons']['secondary_bg'] ?? null),
            'secondary_text' => $theme['button_secondary_text'] ?? ($theme['buttons']['secondary_text'] ?? null),
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        if (is_array($theme['button_config'] ?? null)) {
            $buttonConfig = array_merge($buttonConfig, $theme['button_config']);
        }

        $navbarConfig = array_filter([
            'style' => $theme['navbar_style'] ?? ($theme['navbar']['style'] ?? null),
            'background' => $theme['navbar_background'] ?? ($theme['navbar']['background'] ?? null),
            'text_color' => $theme['navbar_text_color'] ?? ($theme['navbar']['text_color'] ?? null),
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        if (is_array($theme['navbar_config'] ?? null)) {
            $navbarConfig = array_merge($navbarConfig, $theme['navbar_config']);
        }

        $layoutConfig = array_filter([
            'mode' => $theme['layout_mode'] ?? ($theme['layout']['mode'] ?? null),
            'container_width' => $theme['container_width'] ?? ($theme['layout']['container_width'] ?? null),
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        if (is_array($theme['layout_config'] ?? null)) {
            $layoutConfig = array_merge($layoutConfig, $theme['layout_config']);
        }

        $headingStyles = is_array($theme['heading_styles'] ?? null)
            ? $theme['heading_styles']
            : (is_array($typography['headings'] ?? null) ? $typography['headings'] : []);

        $customCss = $this->sanitizer->sanitizeCss(
            isset($theme['custom_css']) ? (string) $theme['custom_css'] : null
        );

        $themeSetting = DB::transaction(function () use (
            $resolvedWebsiteId,
            $theme,
            $colors,
            $typography,
            $headingStyles,
            $buttonConfig,
            $navbarConfig,
            $layoutConfig,
            $backgroundImageUrl,
            $customCss
        ): ThemeSetting {
            return ThemeSetting::updateOrCreate(
                ['central_website_id' => $resolvedWebsiteId],
                [
                    'central_theme_id' => $theme['theme_id'] ?? $theme['id'] ?? null,
                    'theme_name' => $theme['theme_name'] ?? $theme['name'] ?? null,
                    'primary_color' => $theme['primary_color'] ?? $colors['primary'] ?? null,
                    'secondary_color' => $theme['secondary_color'] ?? $theme['accent_color'] ?? $colors['secondary'] ?? $colors['accent'] ?? null,
                    'background_color' => $theme['background_color'] ?? $colors['background'] ?? null,
                    'surface_color' => $theme['surface_color'] ?? $colors['surface'] ?? null,
                    'text_color' => $theme['text_color'] ?? $colors['text'] ?? null,
                    'heading_font' => $theme['heading_font'] ?? $typography['heading_font'] ?? $theme['font_family'] ?? $typography['font_family'] ?? null,
                    'body_font' => $theme['body_font'] ?? $typography['body_font'] ?? $theme['font_family'] ?? $typography['font_family'] ?? null,
                    'heading_styles' => $headingStyles,
                    'button_config' => $buttonConfig,
                    'navbar_config' => $navbarConfig,
                    'layout_config' => $layoutConfig,
                    'background_image_url' => $backgroundImageUrl,
                    'custom_css' => $customCss,
                    'raw_config' => $theme,
                    'source' => 'codebasehub',
                    'synced_at' => now(),
                ]
            );
        });

        $this->cacheInvalidation->invalidateWebsite($resolvedWebsiteId, 'theme');

        return $themeSetting;
    }
}

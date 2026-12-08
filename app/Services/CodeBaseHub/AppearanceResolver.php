<?php

namespace App\Services\CodeBaseHub;

use App\Models\CodeBaseHubSiteProfile;
use App\Models\Setting;
use App\Models\ThemeSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppearanceResolver
{
    public function __construct(
        protected MediaSyncService $mediaSync,
        protected HtmlSanitizer $sanitizer,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Resolve merged appearance tokens from local synced theme settings with Vocabot defaults.
     *
     * @return array<string, mixed>
     */
    public function resolve(?int $websiteId = null): array
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        $defaults = $this->defaultTokens();

        if (! config('codebasehub.enabled', true) || $resolvedWebsiteId <= 0) {
            return $defaults;
        }

        $ttl = max(0, (int) config('codebasehub.cache_ttl', 300));
        $cacheKey = $this->cacheInvalidation->themeKey($resolvedWebsiteId);

        $load = function () use ($resolvedWebsiteId, $defaults): array {
            try {
                if (! Schema::hasTable('theme_settings')) {
                    return $defaults;
                }

                $theme = ThemeSetting::query()
                    ->where('central_website_id', $resolvedWebsiteId)
                    ->first();

                $profile = Schema::hasTable('codebasehub_site_profiles')
                    ? CodeBaseHubSiteProfile::query()->where('central_website_id', $resolvedWebsiteId)->first()
                    : null;

                return $this->mergeThemeAndProfile($defaults, $theme, $profile, $resolvedWebsiteId);
            } catch (Throwable) {
                return $defaults;
            }
        };

        if ($ttl > 0) {
            return Cache::remember($cacheKey, $ttl, $load);
        }

        return $load();
    }

    /**
     * Resolve merged public site profile & SEO defaults for layout and views.
     *
     * @return array<string, mixed>
     */
    public function resolveSiteContext(?int $websiteId = null): array
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        $defaults = [
            'name' => 'Vocabot',
            'description' => 'Vocabot is a 24/7 AI voice receptionist that answers customer calls, manages reservations and bookings, answers FAQs, and streamlines business workflows.',
            'status' => 'active',
            'contact_email' => 'hello@vocabot.ai',
            'contact_phone' => null,
            'contact_address' => null,
            'business_hours' => 'Mon – Fri, 9:00 AM – 6:00 PM',
            'social_links' => [],
            'seo_defaults' => [],
            'logo_url' => asset('images/logo2.webp'),
            'favicon_url' => asset('images/logo2.webp'),
            'public_settings' => [],
        ];

        if (! config('codebasehub.enabled', true) || $resolvedWebsiteId <= 0) {
            return $defaults;
        }

        $ttl = max(0, (int) config('codebasehub.cache_ttl', 300));
        $cacheKey = $this->cacheInvalidation->siteKey($resolvedWebsiteId);

        $load = function () use ($resolvedWebsiteId, $defaults): array {
            try {
                $profile = Schema::hasTable('codebasehub_site_profiles')
                    ? CodeBaseHubSiteProfile::query()->where('central_website_id', $resolvedWebsiteId)->first()
                    : null;

                $publicSettings = [];
                if (Schema::hasTable('settings')) {
                    $settings = Setting::query()
                        ->where('central_website_id', $resolvedWebsiteId)
                        ->public()
                        ->get();

                    foreach ($settings as $setting) {
                        $publicSettings[$setting->key] = $setting->typedValue();
                    }
                }

                if ($profile === null) {
                    $defaults['public_settings'] = $publicSettings;

                    return $defaults;
                }

                $logoUrl = $this->mediaSync->resolvePublicUrl($resolvedWebsiteId, $profile->logo_url)
                    ?? $defaults['logo_url'];
                $faviconUrl = $this->mediaSync->resolvePublicUrl($resolvedWebsiteId, $profile->favicon_url)
                    ?? $defaults['favicon_url'];

                return [
                    'name' => $profile->name ?: $defaults['name'],
                    'description' => $profile->description ?: $defaults['description'],
                    'status' => $profile->status ?: $defaults['status'],
                    'contact_email' => $profile->contact_email ?: $defaults['contact_email'],
                    'contact_phone' => $profile->contact_phone ?: $defaults['contact_phone'],
                    'contact_address' => $profile->contact_address ?: $defaults['contact_address'],
                    'business_hours' => $profile->business_hours ?: $defaults['business_hours'],
                    'social_links' => is_array($profile->social_links) ? $profile->social_links : [],
                    'seo_defaults' => is_array($profile->seo_defaults) ? $profile->seo_defaults : [],
                    'logo_url' => $logoUrl,
                    'favicon_url' => $faviconUrl,
                    'public_settings' => $publicSettings,
                ];
            } catch (Throwable) {
                return $defaults;
            }
        };

        if ($ttl > 0) {
            return Cache::remember($cacheKey, $ttl, $load);
        }

        return $load();
    }

    /**
     * Build the Google Fonts stylesheet URL covering heading and body fonts.
     */
    public function getGoogleFontUrl(?int $websiteId = null): ?string
    {
        $tokens = $this->resolve($websiteId);
        $fonts = array_values(array_unique(array_filter([
            (string) ($tokens['heading_font'] ?? ''),
            (string) ($tokens['body_font'] ?? ''),
        ])));

        if ($fonts === []) {
            return null;
        }

        $supported = config('theme.google_fonts', []);
        $families = [];

        foreach ($fonts as $font) {
            if (isset($supported[$font])) {
                $families[] = $supported[$font];
            } else {
                $formatted = str_replace(' ', '+', trim($font));
                if ($formatted !== '') {
                    $families[] = "family={$formatted}:wght@400;500;600;700;800";
                }
            }
        }

        if ($families === []) {
            return null;
        }

        return 'https://fonts.googleapis.com/css2?'.implode('&', $families).'&display=swap';
    }

    /**
     * Render CSS custom properties and dynamic theme rules for layouts.app.
     */
    public function renderCssVariables(?int $websiteId = null): string
    {
        $tokens = $this->resolve($websiteId);

        $primary = $this->safeColor((string) $tokens['primary_color'], '#7c3aed');
        $secondary = $this->safeColor((string) $tokens['secondary_color'], '#a855f7');
        $bg = $this->safeColor((string) $tokens['background_color'], '#070313');
        $surface = $this->safeColor((string) $tokens['surface_color'], '#140a2a');
        $text = $this->safeColor((string) $tokens['text_color'], '#ffffff');

        $headingFont = $this->safeFont((string) $tokens['heading_font'], 'Plus Jakarta Sans');
        $bodyFont = $this->safeFont((string) $tokens['body_font'], 'Plus Jakarta Sans');

        $btnRadius = $this->safeCssLength((string) $tokens['button_radius'], '999px');
        $inputRadius = $this->safeCssLength((string) $tokens['input_radius'], '12px');
        $containerWidth = $this->safeCssLength((string) $tokens['container_width'], '1180px');
        $navbarStyle = (string) $tokens['navbar_style'];
        $bgImageUrl = $tokens['background_image_url'] ?? null;
        $customCss = $this->sanitizer->sanitizeCss((string) ($tokens['custom_css'] ?? ''));

        [$pR, $pG, $pB] = $this->hexToRgb($primary);
        [$sR, $sG, $sB] = $this->hexToRgb($secondary);
        [$bgR, $bgG, $bgB] = $this->hexToRgb($bg);

        $midBg = $this->adjustBrightness($bg, 0.18);
        $isLightBg = $this->isLightColor($bg);

        $previewGradient = "linear-gradient(135deg, {$primary} 0%, {$secondary} 100%)";
        $cardBg = $isLightBg
            ? 'rgba(255, 255, 255, 0.92)'
            : "rgba({$bgR}, {$bgG}, {$bgB}, 0.76)";
        $borderVar = "rgba({$sR}, {$sG}, {$sB}, 0.28)";
        $primaryShadow = "0 4px 18px rgba({$pR}, {$pG}, {$pB}, 0.35)";
        $primaryShadowHover = "0 8px 26px rgba({$pR}, {$pG}, {$pB}, 0.50)";

        $pageGradient = "radial-gradient(circle at 50% 0%, rgba({$pR}, {$pG}, {$pB}, 0.18), transparent 38%), "
            ."radial-gradient(circle at 5% 65%, rgba({$sR}, {$sG}, {$sB}, 0.10), transparent 30%), "
            ."radial-gradient(circle at 95% 35%, rgba({$pR}, {$pG}, {$pB}, 0.10), transparent 32%)";

        if (is_string($bgImageUrl) && $bgImageUrl !== '') {
            $safeImgUrl = $this->sanitizer->sanitizeUrl($bgImageUrl, '');
            if ($safeImgUrl !== '') {
                $escapedImg = str_replace(["'", '"', '(', ')'], '', $safeImgUrl);
                $pageGradient = "url('{$escapedImg}'), ".$pageGradient;
            }
        }

        $btnPrimaryBg = $this->safeColor((string) ($tokens['button_primary_bg'] ?? ''), '') ?: $previewGradient;
        $btnPrimaryText = $this->safeColor((string) ($tokens['button_primary_text'] ?? ''), '#ffffff');
        $btnSecondaryText = $this->safeColor((string) ($tokens['button_secondary_text'] ?? ''), $text);

        $navbarBg = $this->safeColor((string) ($tokens['navbar_background'] ?? ''), '') ?: "rgba({$bgR}, {$bgG}, {$bgB}, 0.94)";
        $navbarText = $this->safeColor((string) ($tokens['navbar_text_color'] ?? ''), $text);

        $output = <<<CSS
<style id="cbh-dynamic-theme">
:root {
  /* Standard CodeBaseHub Appearance Tokens */
  --site-primary: {$primary};
  --site-secondary: {$secondary};
  --site-background: {$bg};
  --site-surface: {$surface};
  --site-text: {$text};
  --site-heading-font: '{$headingFont}', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --site-body-font: '{$bodyFont}', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --site-btn-radius: {$btnRadius};
  --site-input-radius: {$inputRadius};

  /* Vocabot Design Tokens */
  --primary-color: {$primary};
  --accent-color: {$secondary};
  --purple: {$primary};
  --magenta: {$secondary};
  --violet: {$primary};
  --bg: {$bg};
  --bg-2: {$midBg};
  --text: {$text};
  --card: {$cardBg};
  --border: {$borderVar};
  --gradient: {$previewGradient};
  --page-gradient: {$pageGradient};
  --shadow-purple: 0 20px 60px rgba({$pR}, {$pG}, {$pB}, 0.25);
  --cbh-font-family: var(--site-body-font);
  --cbh-btn-radius: {$btnRadius};
  --cbh-input-radius: {$inputRadius};
  --container: {$containerWidth};
}

html {
  background: var(--site-background) !important;
}

body {
  font-family: var(--site-body-font) !important;
  color: var(--site-text) !important;
  background-color: var(--site-background) !important;
  background-image: var(--page-gradient) !important;
  background-attachment: fixed !important;
  background-size: cover !important;
}

h1, h2, h3, h4, h5, h6,
.section-head h2,
.section-intro h2,
.section-heading h2,
.policy-heading h2,
.cta-box h2,
.final-cta h2,
.conversation-copy h2,
.benefits h2,
.hero-copy h1,
.solution-hero h1,
.integrations-hero h1,
.contact-hero h1,
.step-content h3,
.solution-card h3,
.policy-card h3,
.footer-col h3 {
  font-family: var(--site-heading-font) !important;
  color: var(--site-text) !important;
}

.gradient-text,
.text-gradient {
  background: var(--gradient) !important;
  -webkit-background-clip: text !important;
  -webkit-text-fill-color: transparent !important;
  display: inline-block;
}

.navbar {
  background: {$navbarBg} !important;
  backdrop-filter: blur(16px) !important;
  border-bottom: 1px solid rgba(255, 255, 255, 0.10) !important;
}

.desktop-nav a,
.mobile-menu a,
.brand,
.navbar .logo {
  color: {$navbarText} !important;
}

.desktop-nav a:hover,
.desktop-nav a.active,
.mobile-menu a:hover,
.mobile-menu a.active {
  color: var(--site-secondary) !important;
}

.btn-primary,
.nav-btn,
.submit-btn,
.mobile-demo,
.cta-btn,
.cta-button,
.primary-btn,
.benefit-btn,
.policy-contact-button,
.action-btn {
  background: {$btnPrimaryBg} !important;
  color: {$btnPrimaryText} !important;
  border-radius: var(--site-btn-radius) !important;
  box-shadow: {$primaryShadow} !important;
}

.btn-primary:hover,
.nav-btn:hover,
.submit-btn:hover,
.cta-btn:hover,
.cta-button:hover,
.primary-btn:hover {
  box-shadow: {$primaryShadowHover} !important;
}

.btn-ghost,
.btn-secondary,
.secondary-btn,
.ghost-btn,
.btn-outline {
  color: {$btnSecondaryText} !important;
  border-color: var(--site-secondary) !important;
  border-radius: var(--site-btn-radius) !important;
}

.btn,
button.btn {
  border-radius: var(--site-btn-radius) !important;
}

input[type="text"],
input[type="email"],
input[type="tel"],
input[type="date"],
input[type="time"],
input[type="number"],
textarea,
select {
  border-radius: var(--site-input-radius) !important;
}

.container,
.nav-inner,
.footer-grid {
  max-width: var(--container) !important;
}
CSS;

        if ($navbarStyle === 'standard') {
            $output .= "\n.navbar { position: relative !important; }\n";
        } elseif ($navbarStyle === 'transparent') {
            $output .= "\n.navbar { position: absolute !important; width: 100% !important; background: transparent !important; backdrop-filter: none !important; border-bottom: none !important; }\n";
        } else {
            $output .= "\n.navbar { position: sticky !important; top: 0 !important; z-index: 1000 !important; }\n";
        }

        if ($customCss !== '') {
            $output .= "\n/* CodeBaseHub Custom CSS */\n".$customCss."\n";
        }

        $output .= "</style>\n";

        return $output;
    }

    /**
     * Build the default appearance token array preserving Vocabot's native design.
     *
     * @return array<string, mixed>
     */
    protected function defaultTokens(): array
    {
        $defaults = config('theme.defaults', []);
        $buttonStyle = (string) ($defaults['button_style'] ?? 'pill');
        $layoutMode = (string) ($defaults['layout_mode'] ?? 'boxed');

        return [
            'primary_color' => (string) ($defaults['primary_color'] ?? '#7c3aed'),
            'secondary_color' => (string) ($defaults['accent_color'] ?? '#a855f7'),
            'background_color' => (string) ($defaults['background_color'] ?? '#070313'),
            'surface_color' => '#140a2a',
            'text_color' => (string) ($defaults['text_color'] ?? '#ffffff'),
            'heading_font' => (string) ($defaults['font_family'] ?? 'Plus Jakarta Sans'),
            'body_font' => (string) ($defaults['font_family'] ?? 'Plus Jakarta Sans'),
            'button_style' => $buttonStyle,
            'button_radius' => $this->buttonRadiusForStyle($buttonStyle),
            'input_radius' => $this->inputRadiusForStyle($buttonStyle),
            'button_primary_bg' => null,
            'button_primary_text' => '#ffffff',
            'button_secondary_text' => (string) ($defaults['text_color'] ?? '#ffffff'),
            'layout_mode' => $layoutMode,
            'container_width' => $this->containerWidthForMode($layoutMode),
            'navbar_style' => (string) ($defaults['navbar_style'] ?? 'sticky'),
            'navbar_background' => null,
            'navbar_text_color' => (string) ($defaults['text_color'] ?? '#ffffff'),
            'background_image_url' => null,
            'custom_css' => (string) ($defaults['custom_css'] ?? ''),
            'logo_url' => asset((string) ($defaults['logo'] ?? 'images/logo2.webp')),
            'favicon_url' => asset((string) ($defaults['logo'] ?? 'images/logo2.webp')),
        ];
    }

    /**
     * Merge synced ThemeSetting and SiteProfile over Vocabot defaults.
     *
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    protected function mergeThemeAndProfile(
        array $defaults,
        ?ThemeSetting $theme,
        ?CodeBaseHubSiteProfile $profile,
        int $websiteId
    ): array {
        $tokens = $defaults;

        if ($theme !== null) {
            if (! empty($theme->primary_color)) {
                $tokens['primary_color'] = $theme->primary_color;
            }
            if (! empty($theme->secondary_color)) {
                $tokens['secondary_color'] = $theme->secondary_color;
            }
            if (! empty($theme->background_color)) {
                $tokens['background_color'] = $theme->background_color;
            }
            if (! empty($theme->surface_color)) {
                $tokens['surface_color'] = $theme->surface_color;
            }
            if (! empty($theme->text_color)) {
                $tokens['text_color'] = $theme->text_color;
            }
            if (! empty($theme->heading_font)) {
                $tokens['heading_font'] = $theme->heading_font;
            }
            if (! empty($theme->body_font)) {
                $tokens['body_font'] = $theme->body_font;
            }

            $btnConfig = is_array($theme->button_config) ? $theme->button_config : [];
            if (! empty($btnConfig['style'])) {
                $tokens['button_style'] = (string) $btnConfig['style'];
                $tokens['button_radius'] = $this->buttonRadiusForStyle($tokens['button_style']);
                $tokens['input_radius'] = $this->inputRadiusForStyle($tokens['button_style']);
            }
            if (! empty($btnConfig['radius'])) {
                $tokens['button_radius'] = (string) $btnConfig['radius'];
            }
            if (! empty($btnConfig['primary_bg'])) {
                $tokens['button_primary_bg'] = (string) $btnConfig['primary_bg'];
            }
            if (! empty($btnConfig['primary_text'])) {
                $tokens['button_primary_text'] = (string) $btnConfig['primary_text'];
            }
            if (! empty($btnConfig['secondary_text'])) {
                $tokens['button_secondary_text'] = (string) $btnConfig['secondary_text'];
            }

            $navConfig = is_array($theme->navbar_config) ? $theme->navbar_config : [];
            if (! empty($navConfig['style'])) {
                $tokens['navbar_style'] = (string) $navConfig['style'];
            }
            if (! empty($navConfig['background'])) {
                $tokens['navbar_background'] = (string) $navConfig['background'];
            }
            if (! empty($navConfig['text_color'])) {
                $tokens['navbar_text_color'] = (string) $navConfig['text_color'];
            }

            $layoutConfig = is_array($theme->layout_config) ? $theme->layout_config : [];
            if (! empty($layoutConfig['mode'])) {
                $tokens['layout_mode'] = (string) $layoutConfig['mode'];
                $tokens['container_width'] = $this->containerWidthForMode($tokens['layout_mode']);
            }
            if (! empty($layoutConfig['container_width'])) {
                $tokens['container_width'] = (string) $layoutConfig['container_width'];
            }

            if (! empty($theme->background_image_url)) {
                $tokens['background_image_url'] = $this->mediaSync->resolvePublicUrl($websiteId, $theme->background_image_url)
                    ?? $theme->background_image_url;
            }

            if (! empty($theme->custom_css)) {
                $tokens['custom_css'] = $theme->custom_css;
            }
        }

        if ($profile !== null) {
            if (! empty($profile->logo_url)) {
                $tokens['logo_url'] = $this->mediaSync->resolvePublicUrl($websiteId, $profile->logo_url)
                    ?? $tokens['logo_url'];
            }
            if (! empty($profile->favicon_url)) {
                $tokens['favicon_url'] = $this->mediaSync->resolvePublicUrl($websiteId, $profile->favicon_url)
                    ?? $tokens['favicon_url'];
            }
        }

        return $tokens;
    }

    public function buttonRadiusForStyle(string $style): string
    {
        return match ($style) {
            'square' => '0px',
            'rounded' => '8px',
            default => '999px',
        };
    }

    public function inputRadiusForStyle(string $style): string
    {
        return match ($style) {
            'square' => '0px',
            'rounded' => '8px',
            default => '12px',
        };
    }

    public function containerWidthForMode(string $mode): string
    {
        return match ($mode) {
            'fluid' => '100%',
            'narrow' => '960px',
            default => '1180px',
        };
    }

    /**
     * Convert 3-character or 6-character hex color to RGB tuple.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $r = hexdec(str_repeat(substr($hex, 0, 1), 2));
            $g = hexdec(str_repeat(substr($hex, 1, 1), 2));
            $b = hexdec(str_repeat(substr($hex, 2, 1), 2));
        } elseif (strlen($hex) === 6 && ctype_xdigit($hex)) {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        } else {
            $r = 124;
            $g = 58;
            $b = 237;
        }

        return [(int) $r, (int) $g, (int) $b];
    }

    public function isLightColor(string $hex): bool
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.5;
    }

    public function adjustBrightness(string $hex, float $percent): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);

        $adjust = static function (int $color) use ($percent): int {
            if ($percent < 0) {
                return (int) max(0, min(255, $color + ($color * $percent)));
            }

            return (int) max(0, min(255, $color + ((255 - $color) * $percent)));
        };

        $newR = str_pad(dechex($adjust($r)), 2, '0', STR_PAD_LEFT);
        $newG = str_pad(dechex($adjust($g)), 2, '0', STR_PAD_LEFT);
        $newB = str_pad(dechex($adjust($b)), 2, '0', STR_PAD_LEFT);

        return "#{$newR}{$newG}{$newB}";
    }

    protected function safeColor(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $trimmed) === 1) {
            return $trimmed;
        }

        return $fallback;
    }

    protected function safeFont(string $value, string $fallback): string
    {
        $cleaned = preg_replace('/[^A-Za-z0-9\s\-]/', '', $value) ?? '';
        $cleaned = trim($cleaned);

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    protected function safeCssLength(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if (preg_match('/^(?:\d+(?:\.\d+)?(?:px|rem|em|%|vw|vh)|0)$/', $trimmed) === 1) {
            return $trimmed;
        }

        return $fallback;
    }
}

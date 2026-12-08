<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CodeBaseHub Theme Identification & Caching
    |--------------------------------------------------------------------------
    |
    | Appearance overrides are synchronized from CodeBaseHub's HTTP API into
    | Vocabot's local theme_settings table and cached per website ID.
    |
    */
    'website_id' => (int) env('CODEBASEHUB_WEBSITE_ID', 0),
    'website_domain' => (string) env('CODEBASEHUB_WEBSITE_DOMAIN', 'vocabot.ai'),
    'cache_ttl' => (int) env('CODEBASEHUB_CACHE_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Default Vocabot Appearance Settings
    |--------------------------------------------------------------------------
    |
    | These default values preserve 100% of the existing Vocabot styling.
    | If no custom theme setting is configured in CodeBaseHub or if the
    | settings are reset to default, these exact values are utilized.
    |
    */
    'defaults' => [
        'primary_color' => '#7c3aed',
        'accent_color' => '#a855f7',
        'background_color' => '#070313',
        'text_color' => '#ffffff',
        'font_family' => 'Plus Jakarta Sans',
        'logo' => 'images/logo2.webp',
        'button_style' => 'pill',
        'layout_mode' => 'boxed',
        'navbar_style' => 'sticky',
        'custom_css' => '',
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Fonts for Dynamic Google Fonts Loading
    |--------------------------------------------------------------------------
    */
    'google_fonts' => [
        'Plus Jakarta Sans' => 'family=Plus+Jakarta+Sans:wght@400;500;600;700;800',
        'Instrument Sans' => 'family=Instrument+Sans:wght@400;500;600;700',
        'Inter' => 'family=Inter:wght@400;500;600;700;800',
        'Roboto' => 'family=Roboto:wght@400;500;700',
        'Outfit' => 'family=Outfit:wght@400;500;600;700;800',
        'Poppins' => 'family=Poppins:wght@400;500;600;700',
        'Open Sans' => 'family=Open+Sans:wght@400;600;700',
        'Merriweather' => 'family=Merriweather:wght@400;700',
        'Playfair Display' => 'family=Playfair+Display:wght@400;600;700',
    ],
];

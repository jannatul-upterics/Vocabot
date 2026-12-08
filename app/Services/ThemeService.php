<?php

namespace App\Services;

use App\Services\CodeBaseHub\AppearanceResolver;

class ThemeService
{
    public function __construct(
        protected AppearanceResolver $resolver,
    ) {}

    /**
     * Retrieve all merged theme settings.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        return $this->resolver->resolve();
    }

    /**
     * Get a specific setting value with fallback.
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        $settings = $this->getSettings();

        return $settings[$key] ?? $default ?? config("theme.defaults.{$key}");
    }

    public function getPrimaryColor(): string
    {
        return (string) $this->getSetting('primary_color', '#7c3aed');
    }

    public function getAccentColor(): string
    {
        return (string) $this->getSetting('secondary_color', '#a855f7');
    }

    public function getBackgroundColor(): string
    {
        return (string) $this->getSetting('background_color', '#070313');
    }

    public function getTextColor(): string
    {
        return (string) $this->getSetting('text_color', '#ffffff');
    }

    public function getFontFamily(): string
    {
        return (string) $this->getSetting('body_font', 'Plus Jakarta Sans');
    }

    public function getButtonStyle(): string
    {
        return (string) $this->getSetting('button_style', 'pill');
    }

    public function getButtonRadius(): string
    {
        return (string) $this->getSetting('button_radius', '999px');
    }

    public function getInputRadius(): string
    {
        return (string) $this->getSetting('input_radius', '12px');
    }

    public function getLayoutMode(): string
    {
        return (string) $this->getSetting('layout_mode', 'boxed');
    }

    public function getContainerMaxWidth(): string
    {
        return (string) $this->getSetting('container_width', '1180px');
    }

    public function getNavbarStyle(): string
    {
        return (string) $this->getSetting('navbar_style', 'sticky');
    }

    public function getCustomCss(): string
    {
        return (string) $this->getSetting('custom_css', '');
    }

    public function getLogoUrl(): string
    {
        return (string) $this->getSetting('logo_url', asset('images/logo2.webp'));
    }

    public function getFaviconUrl(): string
    {
        return (string) $this->getSetting('favicon_url', asset('images/logo2.webp'));
    }

    public function getGoogleFontUrl(): ?string
    {
        return $this->resolver->getGoogleFontUrl();
    }

    public function renderCssVariables(): string
    {
        return $this->resolver->renderCssVariables();
    }
}

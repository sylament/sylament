<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Sylament\Panels\Enums\ThemeMode;
use Sylament\Support\Assets\Css;
use Sylament\Support\Assets\Theme;

use function Sylament\Support\blank;

trait HasTheme
{
    protected string|Theme|null $theme = null;

    protected ThemeMode $defaultThemeMode = ThemeMode::System;

    public function theme(string|Theme $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    public function getTheme(): Theme
    {
        if (blank($this->theme)) {
            return $this->getDefaultTheme();
        }

        if ($this->theme instanceof Theme) {
            return $this->theme;
        }

        return Theme::make('app', path: $this->theme);
    }

    public function getDefaultTheme(): Theme
    {
        return Theme::make('app', Css::DEFAULT_SHEET);
    }

    public function defaultThemeMode(ThemeMode $mode): static
    {
        $this->defaultThemeMode = $mode;

        return $this;
    }

    public function getDefaultThemeMode(): ThemeMode
    {
        return $this->defaultThemeMode;
    }
}

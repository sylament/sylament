<?php

declare(strict_types=1);

namespace Sylament\Panels;

use Closure;
use Sylament\Panels\Panel\Concerns\HasAssets;
use Sylament\Panels\Panel\Concerns\HasAuth;
use Sylament\Panels\Panel\Concerns\HasAvatars;
use Sylament\Panels\Panel\Concerns\HasBrandLogo;
use Sylament\Panels\Panel\Concerns\HasBrandName;
use Sylament\Panels\Panel\Concerns\HasBreadcrumbs;
use Sylament\Panels\Panel\Concerns\HasColors;
use Sylament\Panels\Panel\Concerns\HasComponents;
use Sylament\Panels\Panel\Concerns\HasDarkMode;
use Sylament\Panels\Panel\Concerns\HasFavicon;
use Sylament\Panels\Panel\Concerns\HasFont;
use Sylament\Panels\Panel\Concerns\HasGlobalSearch;
use Sylament\Panels\Panel\Concerns\HasIcons;
use Sylament\Panels\Panel\Concerns\HasId;
use Sylament\Panels\Panel\Concerns\HasImportmap;
use Sylament\Panels\Panel\Concerns\HasMaxContentWidth;
use Sylament\Panels\Panel\Concerns\HasNavigation;
use Sylament\Panels\Panel\Concerns\HasPlugins;
use Sylament\Panels\Panel\Concerns\HasRenderHooks;
use Sylament\Panels\Panel\Concerns\HasRoutes;
use Sylament\Panels\Panel\Concerns\HasSidebar;
use Sylament\Panels\Panel\Concerns\HasSpaMode;
use Sylament\Panels\Panel\Concerns\HasSubNavigation;
use Sylament\Panels\Panel\Concerns\HasTheme;
use Sylament\Panels\Panel\Concerns\HasTopbar;
use Sylament\Panels\Panel\Concerns\HasTopNavigation;
use Sylament\Panels\Panel\Concerns\HasUnsavedChangesAlerts;
use Sylament\Panels\Panel\Concerns\HasUserMenu;
use Sylament\Panels\Panel\LayoutVariant;
use Sylament\Support\Components\Component;

class Panel extends Component
{
    use HasAssets;
    use HasAuth;
    use HasAvatars;
    use HasBrandLogo;
    use HasBrandName;
    use HasBreadcrumbs;
    use HasColors;
    use HasComponents;
    use HasDarkMode;
    use HasFavicon;
    use HasFont;
    use HasGlobalSearch;
    use HasIcons;
    use HasId;
    use HasImportmap;
    use HasMaxContentWidth;
    use HasNavigation;
    use HasPlugins;
    use HasRenderHooks;
    use HasRoutes;
    use HasSidebar;
    use HasSpaMode;
    use HasSubNavigation;
    use HasTheme;
    use HasTopbar;
    use HasTopNavigation;
    use HasUnsavedChangesAlerts;
    use HasUserMenu;

    protected bool|Closure $isDefault = false;

    /**
     * @var array<Closure>
     */
    protected array $bootCallbacks = [];

    public static function make(): static
    {
        return static::newInstance();
    }

    public function default(bool|Closure $condition = true): static
    {
        $this->isDefault = $condition;

        return $this;
    }

    public function boot(): void
    {
        foreach ($this->getPlugins() as $plugin) {
            $plugin->boot($this);
        }

        foreach ($this->bootCallbacks as $callback) {
            $callback($this);
        }
    }

    public function bootUsing(?Closure $callback): static
    {
        if ($callback instanceof Closure) {
            $this->bootCallbacks[] = $callback;
        }

        return $this;
    }

    public function isDefault(): bool
    {
        return (bool) $this->evaluate($this->isDefault);
    }

    /**
     * @internal the shell's variant, read from the panel's flags on each call
     */
    public function getLayoutVariant(): LayoutVariant
    {
        return new LayoutVariant($this);
    }
}

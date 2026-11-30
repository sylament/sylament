<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel;

use LogicException;
use Sylament\Panels\Panel;

/**
 * @internal the shell's one reading of a panel's layout flags, shared by the document's head script, the layout's
 *     body classes and the live shell, so no two of them can disagree on the variant
 */
class LayoutVariant
{
    protected bool $hasNavigation;

    protected bool $hasTopbar;

    protected bool $hasTopNavigation;

    protected bool $isSidebarCollapsible;

    protected bool $isSidebarFullyCollapsible;

    public function __construct(Panel $panel)
    {
        $this->hasNavigation = $panel->hasNavigation();
        $this->hasTopbar = $panel->hasTopbar();
        $this->hasTopNavigation = $panel->hasTopNavigation();

        if ($this->hasTopNavigation && ! $this->hasTopbar) {
            throw new LogicException(sprintf('The panel [%s] turns on top navigation and turns off its topbar, which leaves no navigation on a wide screen: top navigation renders inside the topbar. Remove `topbar(false)`, or remove `topNavigation()` to keep the sidebar.', $panel->getId()));
        }

        $hasSidebarOnDesktop = $this->hasNavigation && ! $this->hasTopNavigation;

        $this->isSidebarCollapsible = $hasSidebarOnDesktop && $panel->isSidebarCollapsibleOnDesktop();
        $this->isSidebarFullyCollapsible = $hasSidebarOnDesktop && (! $this->isSidebarCollapsible) && $panel->isSidebarFullyCollapsibleOnDesktop();
    }

    public function hasNavigation(): bool
    {
        return $this->hasNavigation;
    }

    public function hasTopbar(): bool
    {
        return $this->hasTopbar;
    }

    public function hasTopNavigation(): bool
    {
        return $this->hasTopNavigation;
    }

    /**
     * The sidebar collapses to an icon rail on a wide screen.
     */
    public function isSidebarCollapsible(): bool
    {
        return $this->isSidebarCollapsible;
    }

    /**
     * The sidebar collapses away entirely on a wide screen; the rail wins when a panel turns both on.
     */
    public function isSidebarFullyCollapsible(): bool
    {
        return $this->isSidebarFullyCollapsible;
    }

    /**
     * Either collapse is on, so a stored collapsed state applies to the sidebar.
     */
    public function isSidebarCollapsibleOnDesktop(): bool
    {
        return $this->isSidebarCollapsible || $this->isSidebarFullyCollapsible;
    }
}

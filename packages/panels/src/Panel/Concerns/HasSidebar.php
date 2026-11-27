<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;

trait HasSidebar
{
    protected string|Closure $sidebarWidth = '18rem';

    protected bool|Closure $hasCollapsibleNavigationGroups = true;

    public function sidebarWidth(string|Closure $width): static
    {
        $this->sidebarWidth = $width;

        return $this;
    }

    public function collapsibleNavigationGroups(bool|Closure $condition = true): static
    {
        $this->hasCollapsibleNavigationGroups = $condition;

        return $this;
    }

    public function hasCollapsibleNavigationGroups(): bool
    {
        return (bool) $this->evaluate($this->hasCollapsibleNavigationGroups);
    }

    public function getSidebarWidth(): string
    {
        return $this->evaluate($this->sidebarWidth);
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use BackedEnum;
use Closure;
use Twig\Markup;

trait HasGroupedIcon
{
    protected string|BackedEnum|Markup|Closure|null $groupedIcon = null;

    public function groupedIcon(string|BackedEnum|Markup|Closure|null $icon): static
    {
        $this->groupedIcon = $icon;

        return $this;
    }

    public function getGroupedIcon(): string|BackedEnum|Markup|null
    {
        return $this->evaluate($this->groupedIcon);
    }

    public function hasGroupedIcon(): bool
    {
        return $this->groupedIcon !== null;
    }
}

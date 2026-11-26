<?php

declare(strict_types=1);

namespace Sylament\Forms\Components\Concerns;

use BackedEnum;
use Closure;
use Sylament\Support\Twig\Template;
use Twig\Markup;

trait HasToggleIcons
{
    protected string|BackedEnum|Markup|Template|Closure|null $offIcon = null;

    protected string|BackedEnum|Markup|Template|Closure|null $onIcon = null;

    public function offIcon(string|BackedEnum|Markup|Template|Closure|null $icon): static
    {
        $this->offIcon = $icon;

        return $this;
    }

    public function onIcon(string|BackedEnum|Markup|Template|Closure|null $icon): static
    {
        $this->onIcon = $icon;

        return $this;
    }

    public function getOffIcon(): string|BackedEnum|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->offIcon));
    }

    public function getOnIcon(): string|BackedEnum|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->onIcon));
    }

    public function hasOffIcon(): bool
    {
        return $this->getOffIcon() !== null;
    }

    public function hasOnIcon(): bool
    {
        return $this->getOnIcon() !== null;
    }
}

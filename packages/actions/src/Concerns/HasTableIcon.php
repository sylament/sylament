<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use BackedEnum;
use Closure;
use Sylament\Support\Twig\Template;
use Twig\Markup;

trait HasTableIcon
{
    protected string|BackedEnum|Markup|Template|Closure|null $tableIcon = null;

    public function tableIcon(string|BackedEnum|Markup|Template|Closure|null $icon): static
    {
        $this->tableIcon = $icon;

        return $this;
    }

    public function getTableIcon(): string|BackedEnum|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->tableIcon));
    }

    public function hasTableIcon(): bool
    {
        return $this->tableIcon !== null;
    }
}

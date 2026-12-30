<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns\Concerns;

use Closure;
use Sylament\Support\Components\Concerns\HasStateTooltip;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait HasTooltip
{
    use HasStateTooltip;

    protected string|Markup|Template|TranslatableInterface|Closure|null $headerTooltip = null;

    public function headerTooltip(string|Markup|Template|TranslatableInterface|Closure|null $tooltip): static
    {
        $this->headerTooltip = $tooltip;

        return $this;
    }

    public function getHeaderTooltip(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->headerTooltip)));
    }
}

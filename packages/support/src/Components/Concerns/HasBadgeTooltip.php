<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Closure;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait HasBadgeTooltip
{
    protected string|Markup|Template|TranslatableInterface|Closure|null $badgeTooltip = null;

    public function badgeTooltip(string|Markup|Template|TranslatableInterface|Closure|null $tooltip): static
    {
        $this->badgeTooltip = $tooltip;

        return $this;
    }

    public function getBadgeTooltip(?string $badge = null): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->badgeTooltip, ['badge' => $badge])));
    }
}

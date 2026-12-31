<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Closure;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait HasStateTooltip
{
    use EvaluatesItemState;

    protected string|Markup|Template|TranslatableInterface|Closure|null $tooltip = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $emptyTooltip = null;

    public function tooltip(string|Markup|Template|TranslatableInterface|Closure|null $tooltip): static
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    public function getTooltip(mixed $state = null, ?object $relatedRecord = null): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->tooltip, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: true))));
    }

    public function emptyTooltip(string|Markup|Template|TranslatableInterface|Closure|null $tooltip): static
    {
        $this->emptyTooltip = $tooltip;

        return $this;
    }

    public function getEmptyTooltip(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->emptyTooltip)));
    }

    public function hasTooltip(): bool
    {
        return $this->tooltip !== null;
    }
}

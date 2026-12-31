<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;

trait HasInlineLabel
{
    protected bool|Closure|null $hasInlineLabel = null;

    public function inlineLabel(bool|Closure|null $condition = true): static
    {
        $this->hasInlineLabel = $condition;

        return $this;
    }

    /**
     * The component's own answer, else its container's; `null` when neither says, or it is in no container.
     */
    public function hasInlineLabel(): ?bool
    {
        return $this->evaluate($this->hasInlineLabel)
            ?? (isset($this->container) ? $this->container->hasInlineLabel() : null);
    }
}

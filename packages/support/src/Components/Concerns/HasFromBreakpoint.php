<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Closure;
use InvalidArgumentException;

trait HasFromBreakpoint
{
    protected string|Closure|null $fromBreakpoint = null;

    public function from(string|Closure|null $breakpoint): static
    {
        $this->fromBreakpoint = $breakpoint;

        return $this;
    }

    public function getFromBreakpoint(): ?string
    {
        $breakpoint = $this->evaluate($this->fromBreakpoint);

        if ($breakpoint !== null && ! in_array($breakpoint, ['sm', 'md', 'lg', 'xl', '2xl'], true)) {
            throw new InvalidArgumentException(sprintf('from() takes sm, md, lg, xl or 2xl, "%s" given.', $breakpoint));
        }

        return $breakpoint;
    }
}

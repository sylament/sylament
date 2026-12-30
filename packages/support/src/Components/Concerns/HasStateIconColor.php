<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Closure;

trait HasStateIconColor
{
    use EvaluatesItemState;

    /**
     * @var string|array<int|string, string|int>|Closure|null
     */
    protected string|array|Closure|null $iconColor = null;

    /**
     * @param string|array<int|string, string|int>|Closure|null $color
     */
    public function iconColor(string|array|Closure|null $color): static
    {
        $this->iconColor = $color;

        return $this;
    }

    /**
     * @return string|array<int|string, string|int>|null
     */
    public function getIconColor(mixed $state = null, ?object $relatedRecord = null): string|array|null
    {
        return $this->evaluate($this->iconColor, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }
}

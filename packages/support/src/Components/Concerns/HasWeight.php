<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Closure;
use Sylament\Support\Enums\FontWeight;

trait HasWeight
{
    use EvaluatesItemState;

    protected FontWeight|string|Closure|null $weight = null;

    public function weight(FontWeight|string|Closure|null $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    public function getWeight(mixed $state = null, ?object $relatedRecord = null): FontWeight|string|null
    {
        $weight = $this->evaluate($this->weight, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));

        if (!is_string($weight)) {
            return $weight;
        }

        return FontWeight::tryFrom($weight) ?? $weight;
    }

    public function getWeightClass(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        $weight = func_num_args() > 0 ? $this->getWeight($state, $relatedRecord) : $this->getWeight();

        if ($weight instanceof FontWeight) {
            return 'sy-font-' . $weight->value;
        }

        return $weight;
    }

    public function hasWeight(): bool
    {
        return $this->weight !== null;
    }
}

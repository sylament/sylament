<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Closure;
use LogicException;
use Sylament\Support\Contracts\HasColor as ColorContract;

use function Sylament\Support\filled;

trait HasStateColor
{
    use EvaluatesItemState;

    /**
     * @var string|array<int|string, string|int>|bool|Closure|null
     */
    protected string|array|bool|Closure|null $color = null;

    /**
     * @param string|array<int|string, string|int>|bool|Closure|null $color
     */
    public function color(string|array|bool|Closure|null $color): static
    {
        $this->color = $color;

        return $this;
    }

    /**
     * @param array<mixed>|Closure $colors
     */
    public function colors(array|Closure $colors): static
    {
        $this->color(static function (self $colorable, mixed $state, ?object $relatedRecord) use ($colors) {
            $parameters = $colorable->getStateEvaluationParameters($state, $relatedRecord, hasState: true);
            $colors = $colorable->evaluate($colors, $parameters);

            $color = null;

            foreach ($colors as $conditionalColor => $condition) {
                if (is_numeric($conditionalColor)) {
                    $color = $condition;
                } elseif ($condition instanceof Closure && $colorable->evaluate($condition, $parameters)) {
                    $color = $conditionalColor;
                } elseif ($condition === $state) {
                    $color = $conditionalColor;
                }
            }

            return $color;
        });

        return $this;
    }

    /**
     * @return string|array<int|string, string|int>|null
     */
    public function getColor(mixed $state = null, ?object $relatedRecord = null): string|array|null
    {
        $color = $this->evaluate($this->color, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));

        if ($color === true) {
            throw new LogicException(sprintf('Color of %s must be a palette name, a shade map, or false; true given.', $this->describeForFormatting()));
        }

        if ($color === false) {
            return null;
        }

        if (filled($color)) {
            return $color;
        }

        if (! $state instanceof ColorContract) {
            return null;
        }

        return $state->getColor();
    }

    /**
     * @internal
     */
    abstract protected function describeForFormatting(): string;
}

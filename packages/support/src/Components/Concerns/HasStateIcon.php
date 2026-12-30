<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use Closure;
use LogicException;
use Sylament\Support\Contracts\HasIcon as IconContract;
use Sylament\Support\Enums\IconPosition;
use Sylament\Support\Twig\Template;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait HasStateIcon
{
    use EvaluatesItemState;

    protected string|BackedEnum|Markup|Template|bool|Closure|null $icon = null;

    protected IconPosition|string|Closure|null $iconPosition = null;

    public function icon(string|BackedEnum|Markup|Template|bool|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * @param array<mixed>|Closure $icons
     */
    public function icons(array|Closure $icons): static
    {
        $this->icon(static function (self $iconable, mixed $state, ?object $relatedRecord) use ($icons) {
            $parameters = $iconable->getStateEvaluationParameters($state, $relatedRecord, hasState: true);
            $icons = $iconable->evaluate($icons, $parameters);

            $icon = null;

            foreach ($icons as $conditionalIcon => $condition) {
                if (is_numeric($conditionalIcon)) {
                    $icon = $condition;
                } elseif ($condition instanceof Closure && $iconable->evaluate($condition, $parameters)) {
                    $icon = $conditionalIcon;
                } elseif ($condition === $state) {
                    $icon = $conditionalIcon;
                }
            }

            return $icon;
        });

        return $this;
    }

    public function iconPosition(IconPosition|string|Closure|null $iconPosition): static
    {
        $this->iconPosition = $iconPosition;

        return $this;
    }

    public function getIcon(mixed $state = null, ?object $relatedRecord = null): string|BackedEnum|Markup|null
    {
        $icon = $this->renderTemplate($this->evaluate($this->icon, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0)));

        if ($icon === true) {
            throw new LogicException(sprintf('Icon of %s must be an icon name, an enum, markup, or false; true given.', $this->describeForFormatting()));
        }

        if ($icon === false) {
            return null;
        }

        if (filled($icon)) {
            return $icon;
        }

        if (! $state instanceof IconContract) {
            return null;
        }

        return $state->getIcon();
    }

    public function getIconPosition(): IconPosition
    {
        $position = $this->evaluate($this->iconPosition);

        if ($position instanceof IconPosition) {
            return $position;
        }

        if (blank($position)) {
            return IconPosition::Before;
        }

        return IconPosition::from($position);
    }

    public function hasIcon(): bool
    {
        return $this->icon !== null && $this->icon !== false;
    }

    /**
     * @internal
     */
    abstract protected function describeForFormatting(): string;
}

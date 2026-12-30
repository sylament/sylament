<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use Closure;
use Stringable;
use Sylament\Support\Contracts\HasLabel;
use Sylament\Support\Enums\IconSize;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait HasIconItems
{
    use HasIconManager;
    use HasStateColor {
        getColor as getBaseColor;
    }
    use HasStateIcon {
        getIcon as getBaseIcon;
    }
    use HasStateItems;

    protected bool|Closure|null $isBoolean = null;

    /**
     * @var string|array<int|string, string|int>|Closure|null
     */
    protected string|array|Closure|null $falseColor = null;

    protected string|BackedEnum|Markup|Template|Closure|false|null $falseIcon = null;

    /**
     * @var string|array<int|string, string|int>|Closure|null
     */
    protected string|array|Closure|null $trueColor = null;

    protected string|BackedEnum|Markup|Template|Closure|false|null $trueIcon = null;

    protected bool|Closure $isListWithLineBreaks = false;

    protected IconSize|string|Closure|null $size = null;

    public function boolean(bool|Closure $condition = true): static
    {
        $this->isBoolean = $condition;

        return $this;
    }

    public function listWithLineBreaks(bool|Closure $condition = true): static
    {
        $this->isListWithLineBreaks = $condition;

        return $this;
    }

    /**
     * @param string|array<int|string, string|int>|Closure|null $color
     */
    public function false(string|BackedEnum|Markup|Template|Closure|false|null $icon = null, string|array|Closure|null $color = null): static
    {
        $this->falseIcon($icon);
        $this->falseColor($color);

        return $this;
    }

    /**
     * @param string|array<int|string, string|int>|Closure|null $color
     */
    public function falseColor(string|array|Closure|null $color): static
    {
        $this->boolean();
        $this->falseColor = $color;

        return $this;
    }

    public function falseIcon(string|BackedEnum|Markup|Template|Closure|false|null $icon): static
    {
        $this->boolean();
        $this->falseIcon = $icon;

        return $this;
    }

    /**
     * @param string|array<int|string, string|int>|Closure|null $color
     */
    public function true(string|BackedEnum|Markup|Template|Closure|false|null $icon = null, string|array|Closure|null $color = null): static
    {
        $this->trueIcon($icon);
        $this->trueColor($color);

        return $this;
    }

    /**
     * @param string|array<int|string, string|int>|Closure|null $color
     */
    public function trueColor(string|array|Closure|null $color): static
    {
        $this->boolean();
        $this->trueColor = $color;

        return $this;
    }

    public function trueIcon(string|BackedEnum|Markup|Template|Closure|false|null $icon): static
    {
        $this->boolean();
        $this->trueIcon = $icon;

        return $this;
    }

    public function size(IconSize|string|Closure|null $size): static
    {
        $this->size = $size;

        return $this;
    }

    public function getSize(mixed $state): IconSize|string|null
    {
        $size = $this->evaluate($this->size, [
            'state' => $state,
        ]);

        if (blank($size) || $size === 'base') {
            return null;
        }

        if (is_string($size)) {
            return IconSize::tryFrom($size) ?? $size;
        }

        return $size;
    }

    public function getIcon(mixed $state): string|BackedEnum|Markup|null
    {
        if (filled($icon = $this->getBaseIcon($state))) {
            return $icon;
        }

        if (!$this->isBoolean() || $state === null) {
            return null;
        }

        return $state ? $this->getTrueIcon() : $this->getFalseIcon();
    }

    /**
     * @return string|array<int|string, string|int>|null
     */
    public function getColor(mixed $state): string|array|null
    {
        if (filled($color = $this->getBaseColor($state))) {
            return $color;
        }

        if (!$this->isBoolean() || $state === null) {
            return null;
        }

        return $state ? $this->getTrueColor() : $this->getFalseColor();
    }

    /**
     * @return string|array<int|string, string|int>
     */
    public function getFalseColor(): string|array
    {
        return $this->evaluate($this->falseColor) ?? 'danger';
    }

    public function getFalseIcon(): string|BackedEnum|Markup|null
    {
        $icon = $this->renderTemplate($this->evaluate($this->falseIcon));

        if ($icon === false) {
            return null;
        }

        return $icon ?? $this->resolveIcon($this->getDefaultBooleanIcon(false), 'heroicons:x-circle');
    }

    /**
     * @return string|array<int|string, string|int>
     */
    public function getTrueColor(): string|array
    {
        return $this->evaluate($this->trueColor) ?? 'success';
    }

    public function getTrueIcon(): string|BackedEnum|Markup|null
    {
        $icon = $this->renderTemplate($this->evaluate($this->trueIcon));

        if ($icon === false) {
            return null;
        }

        return $icon ?? $this->resolveIcon($this->getDefaultBooleanIcon(true), 'heroicons:check-circle');
    }

    public function isBoolean(): bool
    {
        if (blank($this->isBoolean)) {
            return $this->isBooleanState();
        }

        return (bool) $this->evaluate($this->isBoolean);
    }

    public function isListWithLineBreaks(): bool
    {
        return (bool) $this->evaluate($this->isListWithLineBreaks);
    }

    /**
     * The state's icons, one entry per state value: the icon, its color and size,
     * the screen-reader text alternative that names it, and the raw value the
     * per-item url and tooltip closures were handed. An entry whose icon resolves
     * blank carries nothing but its state — the template skips it whole.
     *
     * @return list<array{state: mixed, icon: string|BackedEnum|Markup|null, color: string|array<int|string, string|int>|null, size: IconSize|string|null, alternative: ?string, url: ?string, tooltip: string|Markup|null}>
     */
    public function getStateItems(): array
    {
        return array_map(
            function (mixed $value): array {
                $icon = $this->getIcon($value);

                if (blank($icon)) {
                    return ['state' => $value, 'icon' => null, 'color' => null, 'size' => null, 'alternative' => null, 'url' => null, 'tooltip' => null];
                }

                $tooltip = $this->getTooltip($value);

                return [
                    'state' => $value,
                    'icon' => $icon,
                    'color' => $this->getColor($value),
                    'size' => $this->getSize($value),
                    'alternative' => $this->getTextAlternative($value, $tooltip),
                    'url' => $this->getUrl($value),
                    'tooltip' => $tooltip,
                ];
            },
            $this->getWrappedState(),
        );
    }

    /**
     * The icon is `aria-hidden`, so this is the only name the item has — and the
     * only accessible name an `<a>` wrapping it gets.
     */
    private function getTextAlternative(mixed $state, string|Markup|null $tooltip): ?string
    {
        $alternative = match (true) {
            filled($tooltip) => $tooltip,
            $this->isBoolean() => $this->translateText($this->getBooleanIconText((bool) $state)),
            $state instanceof HasLabel => $this->translateText($state->getLabel()),
            $state instanceof TranslatableInterface => $this->translateText($state),
            $state instanceof BackedEnum => $state->value,
            $state instanceof Markup => strip_tags((string) $state),
            is_scalar($state) || $state instanceof Stringable => $state,
            default => null,
        };

        if (blank($alternative)) {
            return null;
        }

        return mb_trim(strip_tags((string) $alternative));
    }

    /**
     * The icon alias of a boolean arm, not the icon: an application's override of it is resolved here.
     */
    abstract protected function getDefaultBooleanIcon(bool $state): string;

    /**
     * The name of a boolean arm's icon where the item has no tooltip.
     */
    abstract protected function getBooleanIconText(bool $state): TranslatableInterface;

    /**
     * Whether the state is boolean where `boolean()` is unset.
     */
    abstract protected function isBooleanState(): bool;

    abstract public function getTooltip(mixed $state = null): string|Markup|null;

    abstract public function getUrl(mixed $state = null): ?string;
}

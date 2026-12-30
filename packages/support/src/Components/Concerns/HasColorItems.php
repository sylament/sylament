<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use Stringable;
use Twig\Markup;

use function Sylament\Support\sanitize_css_color;

trait HasColorItems
{
    use HasStateItems;

    /**
     * The state's swatches, one entry per state value: the sanitized CSS color the
     * swatch paints and names itself with — null for a value no CSS color syntax
     * admits — the copy control's three values when the item is copyable, the
     * per-item link where the component's `url()` reads the state, and the raw value
     * the per-item tooltip closure was handed.
     *
     * @return list<array{state: mixed, color: ?string, copyable: bool, copyableState: ?string, copyMessage: ?string, copyMessageDuration: ?int, url: ?string, tooltip: string|Markup|null}>
     */
    public function getStateItems(): array
    {
        return array_map(
            function (mixed $value): array {
                $isCopyable = $this->isCopyable($value);

                return [
                    'state' => $value,
                    'color' => $this->getSanitizedColor($value),
                    'copyable' => $isCopyable,
                    'copyableState' => $isCopyable ? ($this->getCopyableState($value) ?? $this->stringify($value)) : null,
                    'copyMessage' => $isCopyable ? $this->getCopyMessage($value) : null,
                    'copyMessageDuration' => $isCopyable ? $this->getCopyMessageDuration($value) : null,
                    'url' => $this->getUrl($value),
                    'tooltip' => $this->getTooltip($value),
                ];
            },
            $this->getWrappedState(),
        );
    }

    private function getSanitizedColor(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        return sanitize_css_color(is_string($value) ? $value : null);
    }

    private function stringify(mixed $value): ?string
    {
        return is_scalar($value) || $value instanceof Stringable ? (string) $value : null;
    }

    abstract public function isCopyable(mixed $state): bool;

    abstract public function getCopyableState(mixed $state): ?string;

    abstract public function getCopyMessage(mixed $state): string;

    abstract public function getCopyMessageDuration(mixed $state): int;

    abstract public function getUrl(mixed $state = null): ?string;

    abstract public function getTooltip(mixed $state = null): string|Markup|null;
}

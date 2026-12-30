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
     * the per-item tooltip closure was handed, beside the record it was read off.
     *
     * @return list<array{state: mixed, relatedRecord: object|null, color: ?string, copyable: bool, copyableState: ?string, copyMessage: ?string, copyMessageDuration: ?int, url: ?string, tooltip: string|Markup|null}>
     */
    public function getStateItems(): array
    {
        $values = $this->getWrappedState();

        return array_map(
            function (mixed $value, ?object $relatedRecord): array {
                $isCopyable = $this->isCopyable($value, $relatedRecord);

                return [
                    'state' => $value,
                    'relatedRecord' => $relatedRecord,
                    'color' => $this->getSanitizedColor($value),
                    'copyable' => $isCopyable,
                    'copyableState' => $isCopyable ? ($this->getCopyableState($value, $relatedRecord) ?? $this->stringify($value)) : null,
                    'copyMessage' => $isCopyable ? $this->getCopyMessage($value, $relatedRecord) : null,
                    'copyMessageDuration' => $isCopyable ? $this->getCopyMessageDuration($value, $relatedRecord) : null,
                    'url' => $this->getUrl($value, $relatedRecord),
                    'tooltip' => $this->getTooltip($value, $relatedRecord),
                ];
            },
            $values,
            $this->getRelatedRecordsForState($values),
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

    abstract public function isCopyable(mixed $state = null, ?object $relatedRecord = null): bool;

    abstract public function getCopyableState(mixed $state = null, ?object $relatedRecord = null): ?string;

    abstract public function getCopyMessage(mixed $state = null, ?object $relatedRecord = null): string;

    abstract public function getCopyMessageDuration(mixed $state = null, ?object $relatedRecord = null): int;

    abstract public function getUrl(mixed $state = null, ?object $relatedRecord = null): ?string;

    abstract public function getTooltip(mixed $state = null, ?object $relatedRecord = null): string|Markup|null;
}

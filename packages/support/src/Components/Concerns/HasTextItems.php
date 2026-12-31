<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use Closure;
use LogicException;
use Sylament\Support\Enums\TextSize;
use Twig\Markup;

use function Sylament\Support\blank;

trait HasTextItems
{
    use EvaluatesItemState;
    use HasStateItems;

    protected bool|Closure $isBadge = false;

    protected bool|Closure $isBulleted = false;

    protected bool|Closure $isListWithLineBreaks = false;

    protected int|Closure|null $listLimit = null;

    protected bool|Closure $isLimitedListExpandable = false;

    protected TextSize|string|Closure|null $size = null;

    public function badge(bool|Closure $condition = true): static
    {
        $this->isBadge = $condition;

        return $this;
    }

    public function isBadge(): bool
    {
        return (bool) $this->evaluate($this->isBadge);
    }

    public function bulleted(bool|Closure $condition = true): static
    {
        $this->isBulleted = $condition;

        return $this;
    }

    public function isBulleted(): bool
    {
        return (bool) $this->evaluate($this->isBulleted);
    }

    public function listWithLineBreaks(bool|Closure $condition = true): static
    {
        $this->isListWithLineBreaks = $condition;

        return $this;
    }

    public function isListWithLineBreaks(): bool
    {
        return (bool) $this->evaluate($this->isListWithLineBreaks) || $this->isBulleted();
    }

    public function limitList(int|Closure|null $limit = 3): static
    {
        $this->listLimit = $limit;

        return $this;
    }

    public function getListLimit(): ?int
    {
        return $this->evaluate($this->listLimit);
    }

    public function expandableLimitedList(bool|Closure $condition = true): static
    {
        $this->isLimitedListExpandable = $condition;

        return $this;
    }

    public function isLimitedListExpandable(): bool
    {
        return (bool) $this->evaluate($this->isLimitedListExpandable);
    }

    public function size(TextSize|string|Closure|null $size): static
    {
        $this->size = $size;

        return $this;
    }

    public function getSize(mixed $state = null, ?object $relatedRecord = null): TextSize|string
    {
        $size = $this->evaluate($this->size, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));

        if (blank($size)) {
            return TextSize::Small;
        }

        if (is_string($size)) {
            $size = TextSize::tryFrom($size) ?? $size;
        }

        if ($size === 'base') {
            return TextSize::Medium;
        }

        return $size;
    }

    /**
     * The class fragment templates emit for the size: `sy-size-<value>` for a `TextSize`
     * case, a custom string as-is — so templates never type-sniff the enum-vs-string union.
     */
    public function getSizeClass(mixed $state = null, ?object $relatedRecord = null): string
    {
        $size = func_num_args() > 0 ? $this->getSize($state, $relatedRecord) : $this->getSize();

        if ($size instanceof BackedEnum) {
            return 'sy-size-' . $size->value;
        }

        return $size;
    }

    /**
     * The state's values, paired with the content each renders. A limited list is sliced
     * first — unless the client can expand it in place, which needs every value in the
     * markup — and what survives collapses to one comma-joined entry unless the values
     * are badges or the list breaks onto its own lines, so a color closure on a
     * collapsed cell sees the joined string rather than an item, and no record behind it.
     * Only the links stay with the values: the joined entry has no `url` of its own and
     * carries each value's content and URL in `parts`, which is empty on every other entry.
     * A part that formatted to `Markup` stays one, so it prints as markup; the joined strings are plain.
     *
     * @return list<array{state: mixed, relatedRecord: object|null, content: string|Markup|null, url: ?string, parts: list<array{content: string|Markup, url: ?string}>}>
     */
    public function getStateItems(): array
    {
        $values = $this->getWrappedState();

        if ($values === []) {
            return [];
        }

        $relatedRecords = $this->getRelatedRecordsForState($values);
        $isListWithLineBreaks = $this->isListWithLineBreaks();
        $limit = $this->getListLimit();

        if ($this->countOverListLimit($values) > 0 && (!$isListWithLineBreaks || !$this->isLimitedListExpandable())) {
            $values = array_slice($values, 0, $limit);
            $relatedRecords = array_slice($relatedRecords, 0, $limit);
        }

        if (count($values) > 1 && ! $isListWithLineBreaks && ! $this->isBadge()) {
            $parts = array_map(
                fn(mixed $value, ?object $relatedRecord): array => [
                    'content' => $this->formatStateForItem($value, $relatedRecord) ?? '',
                    'url' => $this->getUrl($value, $relatedRecord),
                ],
                $values,
                $relatedRecords,
            );
            // Security: the joined string is not safe to print raw, since it holds the plain values unescaped.
            $joined = implode(', ', array_column($parts, 'content'));

            return [['state' => $joined, 'relatedRecord' => null, 'content' => $joined, 'url' => null, 'parts' => $parts]];
        }

        return array_map(
            fn(mixed $value, ?object $relatedRecord): array => [
                'state' => $value,
                'relatedRecord' => $relatedRecord,
                'content' => $this->formatStateForItem($value, $relatedRecord),
                'url' => $this->getUrl($value, $relatedRecord),
                'parts' => [],
            ],
            $values,
            $relatedRecords,
        );
    }

    /**
     * How many values `limitList()` keeps out of the rendered list — the image items'
     * sibling, and what the partial counts in its "and N more" message.
     */
    public function getStateOverListLimitCount(): int
    {
        return $this->countOverListLimit($this->getWrappedState());
    }

    /**
     * @param array<int, mixed> $values
     */
    private function countOverListLimit(array $values): int
    {
        $limit = $this->getListLimit();

        if ($limit === null || $limit < 1) {
            return 0;
        }

        $count = count($values);

        return $count > $limit ? $count - $limit : 0;
    }

    /**
     * Narrows `formatState()`'s `mixed` return to the `string|Markup|null` its pipeline
     * actually produces.
     */
    private function formatStateForItem(mixed $value, ?object $relatedRecord): string|Markup|null
    {
        $formatted = $this->formatState($value, $relatedRecord);

        if ($formatted === null || is_string($formatted) || $formatted instanceof Markup) {
            return $formatted;
        }

        throw new LogicException(sprintf('formatState() for %s must return a string, Markup, or null; %s given.', $this->describeForFormatting(), get_debug_type($formatted)));
    }

    abstract public function formatState(mixed $state, ?object $relatedRecord = null): mixed;

    abstract public function getUrl(mixed $state = null, ?object $relatedRecord = null): ?string;

    /**
     * @internal
     */
    abstract protected function describeForFormatting(): string;
}

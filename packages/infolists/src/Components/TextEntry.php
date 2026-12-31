<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use Closure;
use Sylament\Infolists\Components\Concerns\HasAffixActions;
use Sylament\Schemas\Components\Contracts\HasAffixActions as HasAffixActionsContract;
use Sylament\Support\Components\Concerns\CanBeCopied;
use Sylament\Support\Components\Concerns\CanFormatState;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasFontFamily;
use Sylament\Support\Components\Concerns\HasLineClamp;
use Sylament\Support\Components\Concerns\HasStateColor;
use Sylament\Support\Components\Concerns\HasStateIcon;
use Sylament\Support\Components\Concerns\HasStateIconColor;
use Sylament\Support\Components\Concerns\HasTextItems;
use Sylament\Support\Components\Concerns\HasWeight;
use Sylament\Support\Contracts\HasDefaultDataFormattingSettings;
use Twig\Markup;

use function Sylament\Support\blank;

class TextEntry extends Entry implements HasAffixActionsContract
{
    use CanBeCopied;
    use CanFormatState {
        isHtml as private isHtmlOrMarkdown;
    }
    use CanWrap;
    use HasAffixActions;
    use HasFontFamily;
    use HasLineClamp;
    use HasStateColor;
    use HasStateIcon;
    use HasStateIconColor;
    use HasTextItems {
        getStateItems as private getTextStateItems;
    }
    use HasWeight;

    protected string $template = '@SylamentInfolists/partials/TextEntry/index.html.twig';

    protected bool|Closure $isProse = false;

    public function prose(bool|Closure $condition = true): static
    {
        $this->isProse = $condition;

        return $this;
    }

    public function isProse(mixed $state = null, ?object $relatedRecord = null): bool
    {
        return (bool) $this->evaluate($this->isProse, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    public function isHtml(mixed $state = null, ?object $relatedRecord = null): bool
    {
        return func_num_args() > 0
            ? $this->isHtmlOrMarkdown($state, $relatedRecord) || $this->isProse($state, $relatedRecord)
            : $this->isHtmlOrMarkdown() || $this->isProse();
    }

    /**
     * The items of {@see HasTextItems::getStateItems()}, none where every value is blank, so the placeholder shows.
     * Each says whether it is drawn as prose: a joined one when any of its values is, asked with that value's record.
     *
     * @return list<array{state: mixed, relatedRecord: object|null, content: string|Markup|null, url: ?string, parts: list<array{content: string|Markup, url: ?string}>, isProse: bool}>
     */
    public function getStateItems(): array
    {
        $values = $this->getWrappedState();

        if (array_all($values, static fn(mixed $value): bool => blank($value))) {
            return [];
        }

        $relatedRecords = $this->getRelatedRecordsForState($values);
        $isProse = fn(mixed $value, ?object $relatedRecord): bool => $this->isProse($value, $relatedRecord) || $this->isMarkdown($value, $relatedRecord);

        return array_map(
            static fn(array $item): array => [
                ...$item,
                'isProse' => $item['parts'] === []
                    ? $isProse($item['state'], $item['relatedRecord'])
                    : array_any(
                        array_keys($item['parts']),
                        static fn(int $index): bool => $isProse($values[$index], $relatedRecords[$index]),
                    ),
            ],
            $this->getTextStateItems(),
        );
    }

    public function canWrapByDefault(): bool
    {
        return true;
    }

    /**
     * @internal
     */
    protected function getDataFormattingSettings(): HasDefaultDataFormattingSettings
    {
        return $this->getContainer();
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns\Summarizers\Concerns;

use BackedEnum;
use Closure;
use LogicException;
use Stringable;
use Sylament\Support\Components\Concerns\CanFormatValue;
use Sylament\Support\Contracts\HasLabel;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait CanFormatState
{
    use CanFormatValue;

    protected string|TranslatableInterface|Closure|null $placeholder = null;

    public function placeholder(string|TranslatableInterface|Closure|null $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /**
     * A range's pair is handed back whole: the two ends are produced together by the
     * presets that format them, and the template renders each of them itself. A list
     * summary never arrives here as a list at all — its own template data is the raw
     * values and it formats each entry through this method one at a time, so a
     * closure set on one sees a value rather than the collection.
     */
    public function formatState(mixed $state): mixed
    {
        $entry = $state;

        if ($this->formatStateUsing !== null) {
            $state = $this->evaluate($this->formatStateUsing, [
                'state' => $state,
            ]);
        }

        if (is_array($state)) {
            return $state;
        }

        $isMarkup = $state instanceof Markup;

        if ($state instanceof HasLabel) {
            $state = $this->translateText($state->getLabel());

            $isMarkup = $state instanceof Markup;
        } elseif ($state instanceof TranslatableInterface) {
            $state = $this->translateText($state);
        }

        if ($state instanceof BackedEnum) {
            $state = $state->value;
        }

        if ($state !== null && !is_scalar($state) && !$state instanceof Stringable) {
            throw new LogicException(sprintf('State of %s must be stringable; %s given.', $this->describeForFormatting(), get_debug_type($state)));
        }

        $state = (string) $state;

        if (!$isMarkup && $this->isHtml()) {
            $state = $this->sanitizeState($state, $entry, relatedRecord: null);
            $isMarkup = true;
        }

        if (!$isMarkup) {
            $state = $this->truncateCharacters($state, $entry, relatedRecord: null);
        }

        if (mb_trim($state) === '') {
            return $this->translateText($this->evaluate($this->placeholder));
        }

        return $this->affixState($state, $isMarkup, $entry, relatedRecord: null);
    }
}

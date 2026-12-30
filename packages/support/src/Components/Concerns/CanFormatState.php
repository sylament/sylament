<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LogicException;
use Stringable;
use Sylament\Support\Contracts\HasLabel;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\diff_for_humans;

trait CanFormatState
{
    use CanFormatValue;

    protected int|Closure|null $wordLimit = null;

    protected string|Closure|null $wordLimitEnd = null;

    protected string|Closure|null $timezone = null;

    protected bool $isDate = false;

    protected bool $isDateTime = false;

    protected bool $isTime = false;

    public function words(int|Closure|null $words = 100, string|Closure|null $end = '...'): static
    {
        $this->wordLimit = $words;
        $this->wordLimitEnd = $end;

        return $this;
    }

    public function date(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $this->isDate = true;

        $this->formatStateUsing(static function (self $formattable, mixed $state, ?object $relatedRecord) use ($format, $timezone): ?string {
            if (blank($state)) {
                return null;
            }

            return $formattable->toDateTimeImmutable($state)
                ->setTimezone($formattable->resolveTimeZone($timezone, $state, $relatedRecord))
                ->format($formattable->evaluate($format, $formattable->getStateEvaluationParameters($state, $relatedRecord, hasState: true)) ?? $formattable->getDataFormattingSettings()->getDefaultDateDisplayFormat());
        });

        return $this;
    }

    public function dateTime(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $this->isDateTime = true;

        $format ??= static fn(self $formattable): string => $formattable->getDataFormattingSettings()->getDefaultDateTimeDisplayFormat();

        $this->date($format, $timezone);

        return $this;
    }

    public function time(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $this->isTime = true;

        $format ??= static fn(self $formattable): string => $formattable->getDataFormattingSettings()->getDefaultTimeDisplayFormat();

        $this->date($format, $timezone);

        return $this;
    }

    public function since(string|Closure|null $timezone = null): static
    {
        $this->isDateTime = true;

        $this->formatStateUsing(static function (self $formattable, mixed $state, ?object $relatedRecord) use ($timezone): ?string {
            if (blank($state)) {
                return null;
            }

            $timeZone = $formattable->resolveTimeZone($timezone, $state, $relatedRecord);

            return diff_for_humans(
                $formattable->toDateTimeImmutable($state)->setTimezone($timeZone),
                new DateTimeImmutable('now', $timeZone),
            );
        });

        return $this;
    }

    public function dateTooltip(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $this->tooltip(static function (self $formattable, mixed $state, ?object $relatedRecord) use ($format, $timezone): ?string {
            if (blank($state)) {
                return null;
            }

            return $formattable->toDateTimeImmutable($state)
                ->setTimezone($formattable->resolveTimeZone($timezone, $state, $relatedRecord))
                ->format($formattable->evaluate($format, $formattable->getStateEvaluationParameters($state, $relatedRecord, hasState: true)) ?? $formattable->getDataFormattingSettings()->getDefaultDateDisplayFormat());
        });

        return $this;
    }

    public function dateTimeTooltip(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $format ??= static fn(self $formattable): string => $formattable->getDataFormattingSettings()->getDefaultDateTimeDisplayFormat();

        $this->dateTooltip($format, $timezone);

        return $this;
    }

    public function timeTooltip(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $format ??= static fn(self $formattable): string => $formattable->getDataFormattingSettings()->getDefaultTimeDisplayFormat();

        $this->dateTooltip($format, $timezone);

        return $this;
    }

    public function sinceTooltip(string|Closure|null $timezone = null): static
    {
        $this->tooltip(static function (self $formattable, mixed $state, ?object $relatedRecord) use ($timezone): ?string {
            if (blank($state)) {
                return null;
            }

            $timeZone = $formattable->resolveTimeZone($timezone, $state, $relatedRecord);

            return diff_for_humans(
                $formattable->toDateTimeImmutable($state)->setTimezone($timeZone),
                new DateTimeImmutable('now', $timeZone),
            );
        });

        return $this;
    }

    public function timezone(string|Closure|null $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function getWordLimit(mixed $state = null, ?object $relatedRecord = null): ?int
    {
        return $this->evaluate($this->wordLimit, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    public function getWordLimitEnd(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        return $this->evaluate($this->wordLimitEnd, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    public function getTimezone(mixed $state = null, ?object $relatedRecord = null): string
    {
        return $this->evaluate($this->timezone, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0)) ?? date_default_timezone_get();
    }

    public function isDate(): bool
    {
        return $this->isDate;
    }

    public function isDateTime(): bool
    {
        return $this->isDateTime;
    }

    public function isMoney(): bool
    {
        return $this->isMoney;
    }

    public function isNumeric(): bool
    {
        return $this->isNumeric;
    }

    public function isTime(): bool
    {
        return $this->isTime;
    }

    public function getFormattedState(): mixed
    {
        return $this->formatState($this->getState(), $this->getRelatedRecord());
    }

    public function formatState(mixed $state, ?object $relatedRecord = null): mixed
    {
        $item = $state;

        if ($this->formatStateUsing !== null) {
            $state = $this->evaluate($this->formatStateUsing, $this->getStateEvaluationParameters($item, $relatedRecord, hasState: true));
        }

        if (is_array($state)) {
            $state = json_encode($state);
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

        if ($state instanceof DateTimeInterface && ! $state instanceof Stringable) {
            $state = $this->toDateTimeImmutable($state)
                ->setTimezone($this->resolveTimeZone(null, $item, $relatedRecord))
                ->format($this->getDataFormattingSettings()->getDefaultDateTimeDisplayFormat());
        }

        if ($state === null) {
            return null;
        }

        if (! is_scalar($state) && ! $state instanceof Stringable) {
            throw new LogicException(sprintf('State of %s must be stringable; %s given.', $this->describeForFormatting(), get_debug_type($state)));
        }

        $state = (string) $state;

        if (! $isMarkup && $this->isHtml($item, $relatedRecord)) {
            $state = $this->sanitizeState($state, $item, $relatedRecord);
            $isMarkup = true;
        }

        if (! $isMarkup) {
            $state = $this->truncateState($state, $item, $relatedRecord);
        }

        return $this->affixState($state, $isMarkup, $item, $relatedRecord);
    }

    /**
     * The timezone every date arm reads: the per-call one, else the component's, else the
     * process default — Filament's `FilamentTimezone` / `config('app.timezone')` fork
     * has no counterpart here, so one chain answers for `date()`, `time()` and `since()`.
     */
    private function resolveTimeZone(string|Closure|null $timezone, mixed $item, ?object $relatedRecord): DateTimeZone
    {
        return new DateTimeZone($this->evaluate($timezone, $this->getStateEvaluationParameters($item, $relatedRecord, hasState: true)) ?? $this->getTimezone($item, $relatedRecord));
    }

    private function toDateTimeImmutable(mixed $state): DateTimeImmutable
    {
        return match (true) {
            $state instanceof DateTimeInterface => DateTimeImmutable::createFromInterface($state),
            is_int($state) => new DateTimeImmutable('@' . $state),
            is_string($state) => new DateTimeImmutable($state),
            default => throw new LogicException(sprintf('State of %s must be a date, a timestamp or a parseable string; %s given.', $this->describeForFormatting(), get_debug_type($state))),
        };
    }

    private function truncateState(string $state, mixed $item, ?object $relatedRecord): string
    {
        $state = $this->truncateCharacters($state, $item, $relatedRecord);

        if (($wordLimit = $this->getWordLimit($item, $relatedRecord)) && preg_match('/^\s*+(?:\S++\s*+){1,' . $wordLimit . '}/u', $state, $matches) === 1) {
            if (mb_strlen($matches[0]) < mb_strlen($state)) {
                $state = mb_rtrim($matches[0]) . ($this->getWordLimitEnd($item, $relatedRecord) ?? '');
            }
        }

        return $state;
    }

    abstract protected function getRelatedRecord(): ?object;
}

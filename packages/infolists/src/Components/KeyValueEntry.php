<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use BackedEnum;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonSerializable;
use stdClass;
use Stringable;
use Sylament\Support\Contracts\HasLabel;
use Sylament\Support\Twig\Template;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;
use UnitEnum;

use function Sylament\Support\blank;
use function Sylament\Support\wrap;

class KeyValueEntry extends Entry
{
    private const int MAX_PRINTED_DEPTH = 16;

    protected string $template = '@SylamentInfolists/partials/KeyValueEntry/index.html.twig';

    protected string|Markup|Template|TranslatableInterface|Closure|null $keyLabel = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $valueLabel = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->placeholder(new TranslatableMessage('components.entries.key_value.placeholder', domain: 'sylament-infolists'));
    }

    public function keyLabel(string|Markup|Template|TranslatableInterface|Closure|null $label): static
    {
        $this->keyLabel = $label;

        return $this;
    }

    public function valueLabel(string|Markup|Template|TranslatableInterface|Closure|null $label): static
    {
        $this->valueLabel = $label;

        return $this;
    }

    public function getKeyLabel(): string|Markup
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->keyLabel)))
            ?? new TranslatableMessage('components.entries.key_value.columns.key.label', domain: 'sylament-infolists')->trans($this->getTranslator());
    }

    public function getValueLabel(): string|Markup
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->valueLabel)))
            ?? new TranslatableMessage('components.entries.key_value.columns.value.label', domain: 'sylament-infolists')->trans($this->getTranslator());
    }

    /**
     * The entry draws no link per value, so a `url()` over `$state` is the whole table's and reads the whole state.
     */
    public function hasStateBasedUrls(): bool
    {
        return false;
    }

    public function getExtraTemplateData(): array
    {
        return [
            ...parent::getExtraTemplateData(),
            'pairs' => $this->getPairs(),
        ];
    }

    /**
     * The state as the rows of the table, each key and value as it prints. They are a list, since a Traversable may
     * yield one key twice. It never throws over the state, which a browser may have written.
     *
     * @return list<array{key: string|Markup, value: string|Markup}>
     */
    private function getPairs(): array
    {
        $state = $this->getState();

        if ($state instanceof stdClass) {
            $state = get_object_vars($state);
        }

        if (! is_iterable($state)) {
            $state = blank($state) ? [] : wrap($state);
        }

        $pairs = [];

        foreach ($state as $key => $value) {
            $pairs[] = ['key' => $this->formatPairPart($key), 'value' => $this->formatPairPart($value)];
        }

        return $pairs;
    }

    private function formatPairPart(mixed $part): string|Markup
    {
        // A message can cast to its id, so it is translated before anything else reads it.
        if ($part instanceof TranslatableInterface) {
            return $this->translateText($part);
        }

        if ($part instanceof Markup) {
            return $part;
        }

        if ($part instanceof UnitEnum) {
            return $this->formatEnum($part);
        }

        $printable = $this->toPrintable($part, depth: 0);

        return match (true) {
            $printable === null => '',
            is_string($printable) => $printable,
            default => (string) json_encode($printable, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
        };
    }

    private function formatEnum(UnitEnum $enum): string|Markup
    {
        $label = $enum instanceof HasLabel ? $this->translateText($enum->getLabel()) : null;

        return $label ?? ($enum instanceof BackedEnum ? (string) $enum->value : $enum->name);
    }

    /**
     * The part as what `json_encode()` prints whole, built by one step per level. Security: an object answers for what
     * it prints, so none of its properties is read and no relation of an entity is loaded.
     */
    private function toPrintable(mixed $part, int $depth): mixed
    {
        return match (true) {
            $part instanceof TranslatableInterface => (string) $this->translateText($part),
            $part instanceof Markup => (string) $part,
            $part instanceof UnitEnum => (string) $this->formatEnum($part),
            $part instanceof DateTimeInterface => DateTimeImmutable::createFromInterface($part)
                ->setTimezone(new DateTimeZone(date_default_timezone_get()))
                ->format($this->getContainer()->getDefaultDateTimeDisplayFormat()),
            is_float($part) && ! is_finite($part) => is_nan($part) ? 'NAN' : ($part > 0 ? 'INF' : '-INF'),
            $part === null || is_scalar($part) => $part,
            // A structure that holds itself ends here.
            $depth >= self::MAX_PRINTED_DEPTH => get_debug_type($part),
            is_iterable($part) => $this->toPrintableEntries($part, $depth),
            $part instanceof stdClass => (object) $this->toPrintableEntries(get_object_vars($part), $depth),
            $part instanceof JsonSerializable => $this->toPrintable($part->jsonSerialize(), $depth + 1),
            $part instanceof Stringable => (string) $part,
            default => get_debug_type($part),
        };
    }

    /**
     * The entries under their printed keys where each names one, and a list of the values otherwise.
     *
     * @param iterable<mixed> $entries
     *
     * @return array<mixed>
     */
    private function toPrintableEntries(iterable $entries, int $depth): array
    {
        $keys = [];
        $values = [];

        foreach ($entries as $key => $value) {
            $keys[] = is_int($key) || is_string($key) ? $key : (string) $this->formatPairPart($key);
            $values[] = $this->toPrintable($value, $depth + 1);
        }

        $keyed = array_combine($keys, $values);

        return count($keyed) === count($values) ? $keyed : $values;
    }
}

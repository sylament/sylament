<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use BackedEnum;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use IteratorAggregate;
use LogicException;
use stdClass;
use Stringable;
use Sylament\Support\Contracts\HasLabel;
use Sylament\Support\Twig\Template;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Traversable;
use Twig\Markup;
use UnitEnum;

use function Sylament\Support\blank;

class KeyValueEntry extends Entry
{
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

    public function getExtraTemplateData(): array
    {
        return [
            ...parent::getExtraTemplateData(),
            'pairs' => $this->getPairs(),
        ];
    }

    /**
     * The state as the rows of the table, each key and value as it prints. They are a list, since a Traversable may
     * yield one key twice.
     *
     * @return list<array{key: string|Markup, value: string|Markup}>
     *
     * @throws LogicException when the state is neither blank nor one that holds pairs
     */
    private function getPairs(): array
    {
        $state = $this->getState();

        if ($state instanceof stdClass) {
            $state = get_object_vars($state);
        }

        if (! is_iterable($state)) {
            if (blank($state)) {
                return [];
            }

            throw new LogicException(sprintf(
                'The state of %s must be an array, a Traversable or a stdClass of pairs; %s given. Give it the pairs with state().',
                $this->describeForFormatting(),
                get_debug_type($state),
            ));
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

        // Before `Stringable`, which a Doctrine collection is, printing as its object hash.
        if ($part instanceof IteratorAggregate || ($part instanceof Traversable && ! $part instanceof Stringable)) {
            $part = iterator_to_array($part);
        }

        if ($part === null || is_string($part) || is_int($part) || is_float($part) || $part instanceof Stringable) {
            return (string) $part;
        }

        if ($part instanceof UnitEnum) {
            $label = $part instanceof HasLabel ? $this->translateText($part->getLabel()) : null;

            return $label ?? ($part instanceof BackedEnum ? (string) $part->value : $part->name);
        }

        if ($part instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($part)
                ->setTimezone(new DateTimeZone(date_default_timezone_get()))
                ->format($this->getContainer()->getDefaultDateTimeDisplayFormat());
        }

        // A boolean reads as `true` or `false` here, since an empty cell says that there is no value.
        $json = json_encode($part, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

        // No value of a record may break the page: what JSON cannot hold shows as its type.
        return $json === false ? get_debug_type($part) : $json;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Forms\Components;

use BackedEnum;
use Closure;
use InvalidArgumentException;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\Concerns\CanBeAutofocused;
use Sylament\Forms\Components\Concerns\CanBeValidated;
use Sylament\Forms\Components\Concerns\HasEnum;
use Sylament\Forms\Components\Concerns\HasExtraFieldWrapperAttributes;
use Sylament\Forms\Components\Concerns\HasHelperText;
use Sylament\Forms\Components\Concerns\HasPlaceholder;
use Sylament\Forms\Components\Concerns\ResolvesRepeaterSiblingContext;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Concerns\CanBeMarkedAsRequired;
use Sylament\Schemas\Components\Concerns\HasHint;
use Sylament\Schemas\Components\Concerns\HasLabel;
use Sylament\Schemas\Components\Concerns\HasName;
use Sylament\Schemas\Components\Concerns\HasSlotSchemas;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Casts\Contracts\StateCast;
use Sylament\Schemas\State\Casts\EnumStateCast;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;
use function Symfony\Component\String\u;

abstract class Field extends Component implements HasValidationConstraints
{
    use CanBeAutofocused;
    use CanBeMarkedAsRequired;
    use CanBeValidated;
    use HasEnum;
    use HasExtraFieldWrapperAttributes;
    use HasHelperText;
    use HasHint;
    use HasLabel {
        getLabel as getBaseLabel;
    }
    use HasName;
    use HasPlaceholder;
    use HasSlotSchemas {
        getSlotSchemaKeys as private getSharedSlotSchemaKeys;
    }
    use ResolvesRepeaterSiblingContext;

    public const string ABOVE_ERROR_MESSAGE_SCHEMA_KEY = 'above_error_message';

    public const string BELOW_ERROR_MESSAGE_SCHEMA_KEY = 'below_error_message';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpHint();
    }

    public static function make(?string $name = null): static
    {
        $name ??= static::getDefaultName();

        if (blank($name)) {
            throw new InvalidArgumentException(sprintf('Field of class [%s] must have a unique name, passed to the [make()] method.', static::class));
        }

        $field = static::newInstance();

        $field->name($name);
        $field->statePath($name);

        $field->configure();

        return $field;
    }

    public static function getDefaultName(): ?string
    {
        return null;
    }

    public function getLabel(): string|Markup|null
    {
        if (filled($label = $this->getBaseLabel())) {
            return $label;
        }

        return $this->getDefaultLabel();
    }

    protected function getDefaultLabel(): ?string
    {
        $name = $this->getName();

        if ($name === null) {
            return null;
        }

        $label = (string) u($name)->afterLast('.')->kebab()->replace('-', ' ')->title();

        return $this->shouldTranslateLabel ? $this->getTranslator()->trans($label) : $label;
    }

    /**
     * @return list<string>
     */
    public function getErrorMessages(): array
    {
        return $this->getLiveComponentOrNull()?->getErrorsForSchemaStatePath($this->getStatePath()) ?? [];
    }

    public function hasValidationError(): bool
    {
        return $this->getErrorMessages() !== [];
    }

    /**
     * @return list<string>
     */
    public function getDescriptionIds(): array
    {
        if ($this->getFieldWrapperView() === FusedGroup::PLAIN_FIELD_WRAPPER_VIEW) {
            return [];
        }

        $ids = [];

        if (filled($helperTextId = $this->getHelperTextId())) {
            $ids[] = $helperTextId;
        }

        if ($this->hasValidationError()) {
            $ids[] = $this->getId() . '-error';
        }

        if (filled($this->getRequiredDescription())) {
            $ids[] = $this->getId() . '-required';
        }

        return $ids;
    }

    public function getRequiredDescription(): ?string
    {
        return null;
    }

    /**
     * @return array{'aria-describedby': ?string, 'aria-invalid': ?string}
     */
    public function getAccessibilityAttributes(): array
    {
        $descriptionIds = $this->getDescriptionIds();

        return [
            'aria-describedby' => $descriptionIds !== [] ? implode(' ', $descriptionIds) : null,
            'aria-invalid' => $this->hasValidationError() ? 'true' : null,
        ];
    }

    /**
     * @return array<StateCast>
     */
    public function getDefaultStateCasts(): array
    {
        $casts = parent::getDefaultStateCasts();

        $enumCast = $this->getEnumDefaultStateCast();

        if ($enumCast instanceof StateCast) {
            $casts[] = $enumCast;
        }

        return $casts;
    }

    public function getEnumDefaultStateCast(): ?StateCast
    {
        $enum = $this->getEnum();

        if ($enum === null) {
            return null;
        }

        $this->assertBackedEnum($enum);

        return new EnumStateCast($enum);
    }

    /**
     * @internal
     *
     * @phpstan-assert class-string<BackedEnum> $enum
     */
    protected function assertBackedEnum(string $enum): void
    {
        if (is_a($enum, BackedEnum::class, allow_string: true)) {
            return;
        }

        throw new LogicException(sprintf(
            'The [%s] field was given the enum [%s], which is not a backed enum, so its cases cannot round-trip through form state. Back the enum with string or int values.',
            $this->getName() ?? static::class,
            $enum,
        ));
    }

    /**
     * Whether a boolean-valued state has an "unset" resting value beside true and
     * false — a `Select` placeholder does, a checkbox does not.
     */
    public function hasNullableBooleanState(): bool
    {
        return false;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function aboveErrorMessage(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::ABOVE_ERROR_MESSAGE_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function belowErrorMessage(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::BELOW_ERROR_MESSAGE_SCHEMA_KEY);

        return $this;
    }

    /**
     * @return list<string>
     */
    protected function getSlotSchemaKeys(): array
    {
        return [
            ...$this->getSharedSlotSchemaKeys(),
            static::ABOVE_ERROR_MESSAGE_SCHEMA_KEY,
            static::BELOW_ERROR_MESSAGE_SCHEMA_KEY,
        ];
    }
}

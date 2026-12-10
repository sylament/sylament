<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use LogicException;
use ReflectionClass;
use Sylament\Forms\Components\Concerns\CanBeAccepted;
use Sylament\Forms\Components\Concerns\CanBeAutocompleted;
use Sylament\Forms\Components\Concerns\CanBeLengthConstrained;
use Sylament\Forms\Components\Concerns\CanBeReadOnly;
use Sylament\Forms\Components\Concerns\CanLimitItemsCount;
use Sylament\Forms\Components\Concerns\HasAffixes;
use Sylament\Forms\Components\Concerns\HasDatalistOptions;
use Sylament\Forms\Components\Concerns\HasExtraInputAttributes;
use Sylament\Forms\Components\Concerns\HasNestedRecursiveValidationConstraints;
use Sylament\Forms\Components\Concerns\HasStep;
use Sylament\Forms\Components\Field;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Concerns\CanStripCharactersFromState;
use Sylament\Schemas\Components\Concerns\CanTrimState;
use Sylament\Support\Components\Concerns\HasReorderAnimationDuration;

/**
 * The tags under a form field's page title: per group, the section every field has, then each section of
 * Field features or Validation that only some fields have and this one does.
 */
final class FieldFeatures
{
    /**
     * Each row of tags, by its label: the tag of the section every field has, as `<page>#<anchor>` under
     * `docs/public/`. A section joins the group whose page it is on.
     *
     * @var array<string, array{label: string, target: string}>
     */
    public const array GROUPS = [
        'Features' => ['label' => 'Common features', 'target' => 'forms/fields.md#common-features'],
        'Validation' => ['label' => 'Common constraints', 'target' => 'forms/validation.md#common-constraints'],
    ];

    /**
     * Each section only some fields have, as `<page>#<anchor>` under `docs/public/`: its tag's label, and the traits
     * or the class behind it, each with the method whose first mention in the section names the fields that have it.
     * A section names the fields that take its method, so it is read by the trait even where the trait has a contract.
     *
     * @var array<string, array{label: string, traits: array<class-string, string>}>
     */
    public const array SECTIONS = [
        'forms/fields.md#adding-affixes' => ['label' => 'Affixes', 'traits' => [HasAffixes::class => 'prefix()']],
        'forms/fields.md#making-a-field-read-only' => ['label' => 'Read-only', 'traits' => [CanBeReadOnly::class => 'readOnly()']],
        'forms/fields.md#trimming-the-value' => ['label' => 'Trimming', 'traits' => [CanTrimState::class => 'trim()', CanStripCharactersFromState::class => 'stripCharacters()']],
        'forms/fields.md#suggesting-values' => ['label' => 'Suggested values', 'traits' => [HasDatalistOptions::class => 'datalist()', CanBeAutocompleted::class => 'autocomplete()']],
        'forms/fields.md#setting-the-step' => ['label' => 'Step', 'traits' => [HasStep::class => 'step()']],
        'forms/fields.md#adding-attributes-to-the-input' => ['label' => 'Input attributes', 'traits' => [HasExtraInputAttributes::class => 'extraInputAttributes()']],
        'forms/fields.md#timing-the-reorder-animation' => ['label' => 'Reorder animation', 'traits' => [HasReorderAnimationDuration::class => 'reorderAnimationDuration()']],
        'forms/validation.md#limiting-the-length' => ['label' => 'Length limits', 'traits' => [CanBeLengthConstrained::class => 'minLength()']],
        'forms/validation.md#limiting-the-value' => ['label' => 'Value bounds', 'traits' => [TextInput::class => 'minValue()']],
        'forms/validation.md#limiting-the-number-of-items' => ['label' => 'Item limits', 'traits' => [CanLimitItemsCount::class => 'minItems()']],
        'forms/validation.md#requiring-acceptance' => ['label' => 'Acceptance', 'traits' => [CanBeAccepted::class => 'accepted()']],
        'forms/validation.md#validating-each-value' => ['label' => 'Constraints on each value', 'traits' => [HasNestedRecursiveValidationConstraints::class => 'nestedRecursiveConstraint()']],
    ];

    /**
     * One row per group, in `GROUPS` order: its common tag, then each of the group's sections the field has, in
     * `SECTIONS` order. A section is the field's when the field uses one of its traits, through its parents and its
     * traits' traits, or is its class.
     *
     * @param class-string<Field> $field
     *
     * @return list<array{label: string, tags: list<array{label: string, target: string}>}>
     */
    public static function rows(string $field): array
    {
        $rows = [];

        foreach (self::GROUPS as $label => $common) {
            $rows[$label] = ['label' => $label, 'tags' => [$common]];
        }

        foreach (self::SECTIONS as $target => ['label' => $label, 'traits' => $traits]) {
            $group = array_find_key(self::GROUPS, static fn(array $common): bool => self::page($common['target']) === self::page($target))
                ?? throw new LogicException(sprintf('The section %s is on no page of a group.', $target));

            if (array_any(array_keys($traits), static fn(string $traitOrClass): bool => trait_exists($traitOrClass) ? self::uses(new ReflectionClass($field), $traitOrClass) : is_a($field, $traitOrClass, true))) {
                $rows[$group]['tags'][] = ['label' => $label, 'target' => $target];
            }
        }

        return array_values($rows);
    }

    private static function page(string $target): string
    {
        return explode('#', $target, 2)[0];
    }

    /**
     * @template T of object
     *
     * @param ReflectionClass<T> $type
     */
    private static function uses(ReflectionClass $type, string $trait): bool
    {
        foreach ($type->getTraits() as $used) {
            if ($used->getName() === $trait || self::uses($used, $trait)) {
                return true;
            }
        }

        $parent = $type->getParentClass();

        return $parent !== false && self::uses($parent, $trait);
    }
}

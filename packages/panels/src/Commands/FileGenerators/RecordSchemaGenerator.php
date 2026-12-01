<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands\FileGenerators;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\FieldMapping;
use Doctrine\ORM\Mapping\JoinColumnMapping;
use Doctrine\ORM\Mapping\ToOneOwningSideMapping;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Forms\Components\DatePicker;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\TimePicker;
use Sylament\Forms\Components\Toggle;
use Sylament\Schemas\State\RecordManager;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\TextColumn;

use function Symfony\Component\String\u;

/**
 * The form components and table columns `make:sylament-resource --generate` writes for an entity, read from its
 * Doctrine mapping.
 *
 * @internal
 */
final readonly class RecordSchemaGenerator
{
    private const array ARRAY_TYPES = ['simple_array', 'json'];

    private const array STRING_TYPES = ['string', 'ascii_string'];

    private const array NUMERIC_TYPES = ['integer', 'smallint', 'bigint', 'decimal', 'float', 'smallfloat'];

    private const array DATE_TYPES = ['date', 'date_immutable'];

    private const array DATE_TIME_TYPES = ['datetime', 'datetime_immutable', 'datetimetz', 'datetimetz_immutable'];

    private const array TIME_TYPES = ['time', 'time_immutable'];

    private const string FORM_INDENT = '            ';

    private const string TABLE_INDENT = '                ';

    public function __construct(
        private ManagerRegistry $managerRegistry,
    ) {
    }

    /**
     * @param ClassMetadata<object> $metadata
     * @param list<string> $skippedAssociations associations the generated classes leave out, such as the one a relation manager's owner already fills
     *
     * @return array{form: list<string>, table: list<string>, uses: list<string>, notes: list<string>}
     */
    public function generate(ClassMetadata $metadata, string $resourceShortName, array $skippedAssociations = []): array
    {
        $form = [];
        $table = [];
        $uses = [];
        $notes = [];
        $embedded = [];

        foreach ($metadata->fieldMappings as $field => $mapping) {
            if ($mapping->declaredField !== null) {
                $embedded[u($mapping->declaredField)->before('.')->toString()] = true;

                continue;
            }

            if (($metadata->isIdentifier($field) && (! $metadata->isIdentifierNatural())) || ($metadata->versionField === $field)) {
                continue;
            }

            $isTimestamp = $this->isTimestamp($field, $mapping);
            $componentUses = [];
            $component = $this->makeFormComponent($field, $mapping, ! $metadata->isNullable($field), $componentUses);

            if ($component === null) {
                $notes[] = sprintf('Skipped the "%s" field: its "%s" type has no generated component, so add one by hand.', $field, $mapping->type);

                continue;
            }

            if (! $isTimestamp) {
                $form[] = $component;
                $uses = [...$uses, ...$componentUses];
            }

            $column = $this->makeTableColumn($field, $mapping, $isTimestamp, $uses);

            if ($column !== null) {
                $table[] = $column;
            }
        }

        foreach (array_keys($embedded) as $field) {
            $notes[] = sprintf('Skipped the embedded "%s" field: add its components by hand.', $field);
        }

        foreach ($metadata->associationMappings as $association => $mapping) {
            if (in_array($association, $skippedAssociations, true)) {
                continue;
            }

            if (! $mapping instanceof ToOneOwningSideMapping) {
                $notes[] = $mapping->isToMany()
                    ? sprintf('Skipped the "%1$s" association: generate a relation manager for it with `make:sylament-relation-manager %2$s %1$s <title attribute>`.', $association, $resourceShortName)
                    : sprintf('Skipped the "%s" association: it is the inverse side of a one-to-one association.', $association);

                continue;
            }

            $titleAttribute = $this->guessTitleAttribute($mapping->targetEntity);

            if ($titleAttribute === null) {
                $notes[] = sprintf('Skipped the "%s" association: %s has no field to title a related record, so add its select by hand.', $association, $mapping->targetEntity);

                continue;
            }

            $uses[] = Select::class;
            $uses[] = TextColumn::class;
            $form[] = $this->chain("Select::make('{$association}')", [
                "relationship('{$association}', '{$titleAttribute}')",
                ...(array_any($mapping->joinColumns, static fn (JoinColumnMapping $joinColumn): bool => $joinColumn->nullable === false) ? ['required()'] : []),
            ], self::FORM_INDENT);
            $table[] = $this->chain("TextColumn::make('{$association}.{$titleAttribute}')", ['searchable()'], self::TABLE_INDENT);
        }

        return ['form' => $form, 'table' => $table, 'uses' => $uses, 'notes' => $notes];
    }

    /**
     * @param list<string> $uses
     */
    private function makeFormComponent(string $field, FieldMapping $mapping, bool $isRequired, array &$uses): ?string
    {
        $type = $mapping->type;
        $modifiers = [];

        if (($mapping->enumType !== null) && (! in_array($type, self::ARRAY_TYPES, true))) {
            $uses[] = Select::class;
            $uses[] = $mapping->enumType;
            $component = "Select::make('{$field}')";
            $modifiers[] = 'options(' . u($mapping->enumType)->afterLast('\\')->toString() . '::class)';
        } elseif (in_array($type, self::STRING_TYPES, true)) {
            $uses[] = TextInput::class;
            $component = "TextInput::make('{$field}')";
            $name = u($field)->snake()->toString();

            $modifiers = [
                ...(($name === 'email') || str_ends_with($name, '_email') ? ['email()'] : []),
                ...(str_contains($name, 'password') ? ['password()'] : []),
                ...(in_array($name, ['phone', 'tel'], true) || str_ends_with($name, '_phone') ? ['tel()'] : []),
                ...(in_array($name, ['url', 'website'], true) || str_ends_with($name, '_url') || str_ends_with($name, '_website') ? ['url()'] : []),
                ...(($mapping->length !== null) ? ["maxLength({$mapping->length})"] : []),
            ];
        } elseif ($type === 'text') {
            $uses[] = Textarea::class;
            $component = "Textarea::make('{$field}')";
            $modifiers[] = 'columnSpanFull()';
        } elseif (in_array($type, self::NUMERIC_TYPES, true)) {
            $uses[] = TextInput::class;
            $component = "TextInput::make('{$field}')";
            $modifiers[] = 'numeric()';
        } elseif ($type === 'boolean') {
            $uses[] = Toggle::class;
            $component = "Toggle::make('{$field}')";
        } elseif (in_array($type, self::DATE_TYPES, true)) {
            $uses[] = DatePicker::class;
            $component = "DatePicker::make('{$field}')";
        } elseif (in_array($type, self::DATE_TIME_TYPES, true)) {
            $uses[] = DateTimePicker::class;
            $component = "DateTimePicker::make('{$field}')";
        } elseif (in_array($type, self::TIME_TYPES, true)) {
            $uses[] = TimePicker::class;
            $component = "TimePicker::make('{$field}')";
        } else {
            return null;
        }

        return $this->chain($component, [...$modifiers, ...($isRequired ? ['required()'] : [])], self::FORM_INDENT);
    }

    /**
     * @param list<string> $uses
     */
    private function makeTableColumn(string $field, FieldMapping $mapping, bool $isTimestamp, array &$uses): ?string
    {
        $type = $mapping->type;

        if (($type === 'text') || str_contains(u($field)->snake()->toString(), 'password')) {
            return null;
        }

        if (($type === 'boolean') && ($mapping->enumType === null)) {
            $uses[] = IconColumn::class;

            return $this->chain("IconColumn::make('{$field}')", ['boolean()'], self::TABLE_INDENT);
        }

        $uses[] = TextColumn::class;

        $modifiers = match (true) {
            $mapping->enumType !== null => ['badge()'],
            in_array($type, self::STRING_TYPES, true) => ['searchable()'],
            in_array($type, self::NUMERIC_TYPES, true) => ['numeric()', 'sortable()'],
            in_array($type, self::DATE_TYPES, true) => ['date()', 'sortable()'],
            in_array($type, self::DATE_TIME_TYPES, true) => ['dateTime()', 'sortable()'],
            in_array($type, self::TIME_TYPES, true) => ['time()', 'sortable()'],
            default => [],
        };

        return $this->chain("TextColumn::make('{$field}')", [...$modifiers, ...($isTimestamp ? ['toggleable(isToggledHiddenByDefault: true)'] : [])], self::TABLE_INDENT);
    }

    /**
     * A `created`, `updated` or `deleted` date and time, written as `createdAt`, `updated_on` or `deleted`.
     */
    private function isTimestamp(string $field, FieldMapping $mapping): bool
    {
        return in_array($mapping->type, [...self::DATE_TYPES, ...self::DATE_TIME_TYPES, ...self::TIME_TYPES], true)
            && (preg_match('/^(created|updated|deleted)(_at|_on|_date|_time)?$/', u($field)->snake()->toString()) === 1);
    }

    /**
     * The target's `name` or `title` field, else its first string field, else its only identifier field; null when it
     * has none of them, since a composite key names no one field.
     *
     * @param class-string $class
     */
    private function guessTitleAttribute(string $class): ?string
    {
        $metadata = RecordManager::of($this->managerRegistry, $class)->getClassMetadata($class);

        foreach (['name', 'title'] as $field) {
            if ($metadata->hasField($field)) {
                return $field;
            }
        }

        foreach ($metadata->fieldMappings as $field => $mapping) {
            if (($mapping->declaredField === null) && in_array($mapping->type, self::STRING_TYPES, true)) {
                return $field;
            }
        }

        $identifiers = $metadata->getIdentifierFieldNames();

        return (count($identifiers) === 1) && $metadata->hasField($identifiers[0]) ? $identifiers[0] : null;
    }

    /**
     * @param list<string> $modifiers
     */
    private function chain(string $component, array $modifiers, string $indent): string
    {
        if ($modifiers === []) {
            return $indent . $component . ',';
        }

        return $indent . $component . "\n" . implode("\n", array_map(static fn (string $modifier): string => "{$indent}    ->{$modifier}", $modifiers)) . ',';
    }
}

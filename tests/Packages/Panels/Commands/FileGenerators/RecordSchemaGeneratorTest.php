<?php

declare(strict_types=1);

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Commands\FileGenerators\RecordSchemaGenerator;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tests\Fixtures\Entity\Atelier;
use Sylament\Tests\Fixtures\Entity\AtelierApprentice;
use Sylament\Tests\Fixtures\Entity\AtelierLease;
use Sylament\Tests\Fixtures\Entity\ShelfZone;
use Sylament\Tests\Fixtures\Entity\TypeSampler;
use Sylament\Tests\Fixtures\Panels\Record\Placard;

beforeEach(function (): void {
    // The generated chunks by the field they name, each on one line.
    $this->byField = static function (array $chunks): array {
        $named = [];

        foreach ($chunks as $chunk) {
            preg_match("/::make\\('([^']+)'\\)/", $chunk, $name);
            $named[$name[1]] = mb_rtrim((string) preg_replace('/\s+/', ' ', mb_trim($chunk)), ',');
        }

        return $named;
    };
    $this->generate = function (string $class, array $skippedAssociations = [], ?ClassMetadata $metadata = null): array {
        $registry = $this::getContainer()->get(ManagerRegistry::class);

        return new RecordSchemaGenerator($registry)->generate($metadata ?? $registry->getManagerForClass($class)->getClassMetadata($class), 'ThingResource', $skippedAssociations);
    };
});

it('maps each column type to the form component and the table column of the spec, by name for a string', function (string $field, ?string $form, ?string $column): void {
    $generated = ($this->generate)(TypeSampler::class);

    expect(($this->byField)($generated['form'])[$field] ?? null)->toBe($form)
        ->and(($this->byField)($generated['table'])[$field] ?? null)->toBe($column);
})->with([
    'a string' => ['title', "TextInput::make('title') ->maxLength(80) ->required()", "TextColumn::make('title') ->searchable()"],
    'a string named email' => ['email', "TextInput::make('email') ->email() ->maxLength(120) ->required()", "TextColumn::make('email') ->searchable()"],
    'a nullable string ending in email' => ['contactEmail', "TextInput::make('contactEmail') ->email() ->maxLength(120)", "TextColumn::make('contactEmail') ->searchable()"],
    'a string named password, with no column' => ['password', "TextInput::make('password') ->password() ->maxLength(120) ->required()", null],
    'a string named tel' => ['tel', "TextInput::make('tel') ->tel() ->maxLength(40)", "TextColumn::make('tel') ->searchable()"],
    'a string named website, with no length' => ['website', "TextInput::make('website') ->url()", "TextColumn::make('website') ->searchable()"],
    'text, with no column' => ['summary', "Textarea::make('summary') ->columnSpanFull() ->required()", null],
    'an integer' => ['quantity', "TextInput::make('quantity') ->numeric() ->required()", "TextColumn::make('quantity') ->numeric() ->sortable()"],
    'a smallint' => ['standing', "TextInput::make('standing') ->numeric()", "TextColumn::make('standing') ->numeric() ->sortable()"],
    'a bigint' => ['views', "TextInput::make('views') ->numeric()", "TextColumn::make('views') ->numeric() ->sortable()"],
    'a decimal' => ['price', "TextInput::make('price') ->numeric()", "TextColumn::make('price') ->numeric() ->sortable()"],
    'a float' => ['ratio', "TextInput::make('ratio') ->numeric()", "TextColumn::make('ratio') ->numeric() ->sortable()"],
    'a boolean' => ['featured', "Toggle::make('featured') ->required()", "IconColumn::make('featured') ->boolean()"],
    'a date' => ['bornOnImmutable', "DatePicker::make('bornOnImmutable')", "TextColumn::make('bornOnImmutable') ->date() ->sortable()"],
    'an immutable datetime' => ['reviewedAtImmutable', "DateTimePicker::make('reviewedAtImmutable')", "TextColumn::make('reviewedAtImmutable') ->dateTime() ->sortable()"],
    'an immutable datetime with a time zone' => ['zonedAtImmutable', "DateTimePicker::make('zonedAtImmutable')", "TextColumn::make('zonedAtImmutable') ->dateTime() ->sortable()"],
    'an immutable time' => ['opensAtImmutable', "TimePicker::make('opensAtImmutable')", "TextColumn::make('opensAtImmutable') ->time() ->sortable()"],
    'an enum' => ['zone', "Select::make('zone') ->options(ShelfZone::class) ->required()", "TextColumn::make('zone') ->badge()"],
    'a created timestamp, only in the table and hidden there' => ['createdAt', null, "TextColumn::make('createdAt') ->dateTime() ->sortable() ->toggleable(isToggledHiddenByDefault: true)"],
    'an updated timestamp written in snake case' => ['updated_at', null, "TextColumn::make('updated_at') ->dateTime() ->sortable() ->toggleable(isToggledHiddenByDefault: true)"],
    'a deleted timestamp' => ['deletedAt', null, "TextColumn::make('deletedAt') ->dateTime() ->sortable() ->toggleable(isToggledHiddenByDefault: true)"],
    'a generated identifier' => ['id', null, null],
    'a version field' => ['revision', null, null],
]);

it('maps the mutable date and time types, which DBAL deprecates, as their immutable twins, over metadata no schema is built from', function (string $type, string $form, string $column): void {
    $metadata = new ClassMetadata(Placard::class);
    $metadata->mapField(['fieldName' => 'moment', 'type' => $type, 'nullable' => true]);

    $generated = ($this->generate)(Placard::class, metadata: $metadata);

    expect(($this->byField)($generated['form']))->toBe(['moment' => $form])
        ->and(($this->byField)($generated['table']))->toBe(['moment' => $column]);
})->with([
    'a date' => ['date', "DatePicker::make('moment')", "TextColumn::make('moment') ->date() ->sortable()"],
    'a datetime' => ['datetime', "DateTimePicker::make('moment')", "TextColumn::make('moment') ->dateTime() ->sortable()"],
    'a datetime with a time zone' => ['datetimetz', "DateTimePicker::make('moment')", "TextColumn::make('moment') ->dateTime() ->sortable()"],
    'a time' => ['time', "TimePicker::make('moment')", "TextColumn::make('moment') ->time() ->sortable()"],
]);

it('skips a json, a simple array, a binary, a blob and an embeddable with a note each, naming no component for them', function (): void {
    $generated = ($this->generate)(TypeSampler::class);

    expect($generated['notes'])->toBe([
        'Skipped the "metadata" field: its "json" type has no generated component, so add one by hand.',
        'Skipped the "keywords" field: its "simple_array" type has no generated component, so add one by hand.',
        'Skipped the "digest" field: its "binary" type has no generated component, so add one by hand.',
        'Skipped the "payload" field: its "blob" type has no generated component, so add one by hand.',
        'Skipped the embedded "label" field: add its components by hand.',
    ])->and(implode("\n", [...$generated['form'], ...$generated['table']]))->not->toContain('metadata', 'keywords', 'digest', 'payload', 'label');
});

it('names every class the generated components use, the enum included', function (): void {
    $uses = ($this->generate)(TypeSampler::class)['uses'];

    expect(array_unique($uses))->toContain(ShelfZone::class)
        ->and(array_map(static fn (string $class): string => mb_substr($class, (int) mb_strrpos($class, '\\') + 1), array_values(array_unique($uses))))->toEqualCanonicalizing(['TextInput', 'TextColumn', 'Textarea', 'Toggle', 'IconColumn', 'DatePicker', 'DateTimePicker', 'TimePicker', 'Select', 'ShelfZone']);
});

it('imports no form component for a timestamp the form leaves out', function (): void {
    $metadata = new ClassMetadata(Placard::class);
    $metadata->mapField(['fieldName' => 'createdAt', 'type' => 'datetime_immutable']);

    $generated = ($this->generate)(Placard::class, metadata: $metadata);

    expect($generated['form'])->toBe([])
        ->and($generated['uses'])->toBe([TextColumn::class]);
});

it('skips a json and a simple array holding enums with a note, as it skips any other, where a scalar enum gets a select', function (string $type): void {
    $metadata = new ClassMetadata(Placard::class);
    $metadata->mapField(['fieldName' => 'zones', 'type' => $type, 'enumType' => ShelfZone::class]);

    $generated = ($this->generate)(Placard::class, metadata: $metadata);

    expect($generated['form'])->toBe([])
        ->and($generated['table'])->toBe([])
        ->and($generated['uses'])->toBe([])
        ->and($generated['notes'])->toBe([sprintf('Skipped the "zones" field: its "%s" type has no generated component, so add one by hand.', $type)]);
})->with(['a simple array' => ['simple_array'], 'json' => ['json']]);

it("selects a many-to-one and an owning one-to-one by the target's title field, required when a join column is not nullable", function (): void {
    $apprentice = ($this->generate)(AtelierApprentice::class);
    $lease = ($this->generate)(AtelierLease::class);

    expect(($this->byField)($apprentice['form']))->toBe([
        'atelier' => "Select::make('atelier') ->relationship('atelier', 'name')",
        'commission' => "Select::make('commission') ->relationship('commission', 'note') ->required()",
        'quote' => "Select::make('quote') ->relationship('quote', 'note')",
    ])->and(($this->byField)($apprentice['table']))->toBe([
        'atelier.name' => "TextColumn::make('atelier.name') ->searchable()",
        'commission.note' => "TextColumn::make('commission.note') ->searchable()",
        'quote.note' => "TextColumn::make('quote.note') ->searchable()",
    ])->and(($this->byField)($lease['form']))->toBe(['atelier' => "Select::make('atelier') ->relationship('atelier', 'name')"]);
});

it('skips a to-many association with a note naming the relation manager maker, and an inverse one-to-one', function (): void {
    $atelier = ($this->generate)(Atelier::class);

    expect($atelier['notes'])->toBe([
        'Skipped the "easels" association: generate a relation manager for it with `make:sylament-relation-manager ThingResource easels <title attribute>`.',
        'Skipped the "apprentices" association: generate a relation manager for it with `make:sylament-relation-manager ThingResource apprentices <title attribute>`.',
        'Skipped the "lease" association: it is the inverse side of a one-to-one association.',
        'Skipped the "pigments" association: generate a relation manager for it with `make:sylament-relation-manager ThingResource pigments <title attribute>`.',
        'Skipped the "plaques" association: generate a relation manager for it with `make:sylament-relation-manager ThingResource plaques <title attribute>`.',
        'Skipped the "stocks" association: generate a relation manager for it with `make:sylament-relation-manager ThingResource stocks <title attribute>`.',
    ]);
});

it('leaves out the associations it is told to, which a relation manager gets from its owner', function (): void {
    $generated = ($this->generate)(AtelierApprentice::class, ['atelier']);

    expect(implode("\n", $generated['form']))->not->toContain("'atelier'")
        ->and(implode("\n", $generated['form']))->toContain("'commission'");
});

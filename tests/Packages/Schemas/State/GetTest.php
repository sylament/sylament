<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Fieldset;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\IntBackedNumber;
use Sylament\Tests\Fixtures\Schemas\ReaderForm;
use Sylament\Tests\Fixtures\Schemas\Record\ManuscriptWriter;
use Sylament\Tests\Fixtures\Schemas\Record\Posting;
use Sylament\Tests\Fixtures\Schemas\RecordMappingHost;
use Sylament\Tests\Fixtures\Schemas\StringBackedDigit;
use Sylament\Tests\Fixtures\Schemas\StringBackedLetter;
use Symfony\Component\PropertyAccess\Exception\InvalidPropertyPathException;
use Symfony\Component\PropertyAccess\Exception\NoSuchPropertyException;
use Symfony\Component\PropertyAccess\Exception\UninitializedPropertyException;
use Twig\Error\RuntimeError;

it('reads the state of the field a path leads to, its own, one up from its container or an absolute one, flagged or written from the root, through that field', function (): void {
    expect($this->createLiveComponent(ReaderForm::class)->render()->crawler())
        ->toContainElement('label', 'Own true')
        ->toContainElement('label', 'Up true, absolute true, from the root true');
});

it('reads a path no field owns from the host', function (): void {
    expect($this->createLiveComponent(ReaderForm::class)->render()->crawler())->toContainElement('label', "Bag 'Kept'");
});

it('reads a host property outside its bag through a path that climbs out of the root container', function (): void {
    expect($this->createLiveComponent(ReaderForm::class)->render()->crawler())->toContainElement('label', "Host 'Outside'");
});

it('reads a path inside its own component from the host, unless told to search that component too', function (): void {
    expect($this->createLiveComponent(ReaderForm::class)->render()->crawler())
        ->toContainElement('legend', 'Skipped 1')
        ->toContainElement('legend', 'Searched true');
});

describe('of a component that only displays', function (): void {
    it('reads what another one shows, and null at a path nothing holds, in a schema with a live host and without one', function (Closure $schema): void {
        $schema = $schema()->record(new Posting(new ManuscriptWriter('Ada'), 'Dune'))->components([
            DisplayOnlyComponent::make('title'),
            DisplayOnlyComponent::make('author.name'),
            DisplayOnlyComponent::make('line')->constantState(static fn(Get $get): string => var_export([
                $get('title'),
                $get('author.name'),
                $get('typo'),
                $get('typo.deep'),
                $get(''),
                $get('typo', isAbsolute: true),
            ], true)),
            Section::make()->visible(static fn(Get $get): bool => $get('title') === 'Dune' && $get('typo') === null)->components([DisplayOnlyComponent::make('meta')->default('Seen')]),
        ]);

        expect($this->renderViewComponent($schema))
            ->toContainElement("[data-display='line']", "array ( 0 => 'Dune', 1 => 'Ada', 2 => NULL, 3 => NULL, 4 => NULL, 5 => NULL, )")
            ->toContainElement("[data-display='meta']", 'Seen');
    })->with([
        'without a host' => [static fn(): Schema => Schema::make()],
        'on a host without the properties the paths name' => [static fn(): Schema => new RecordMappingHost()->makeSchema()],
    ]);

    it('reads the field of a path, and a property of the host no component names', function (): void {
        $host = new RecordMappingHost();
        $host->data = ['title' => 'Typed', 'extra' => 'Kept'];
        $host->mapping(
            TextInput::make('title'),
            $display = DisplayOnlyComponent::make('line')->constantState(static fn(Get $get): array => [$get('title'), $get('extra'), $get('data', isAbsolute: true)]),
        )->getComponents();

        expect($display->getState())->toBe(['Typed', 'Kept', ['title' => 'Typed', 'extra' => 'Kept']]);
    });

    it('fails, as a field does, where the host has the property but cannot answer it, and at a path that is none', function (string $path, string $exception): void {
        $host = new class implements InteractsWithSchemas {
            use HasSchemas;

            public string $late;
        };
        $host->makeSchema()->components([$display = DisplayOnlyComponent::make('line'), $section = Section::make()])->getComponents();

        expect(fn(): mixed => $display->makeGetUtility()($path))->toThrow($exception)
            ->and(fn(): mixed => $section->makeGetUtility()($path))->toThrow($exception)
            ->and(fn(): mixed => $section->statePath($path)->getRawState())->toThrow($exception);
    })->with([
        'an uninitialized property' => ['late', UninitializedPropertyException::class],
        'a malformed path' => ['a b[', InvalidPropertyPathException::class],
    ]);

    it('leaves a field to fail on a path its host has no property for, and on a schema without a host', function (Closure $schema, string $exception, string $message): void {
        $schema()->components([$field = TextInput::make('data')])->getComponents();

        expect(fn(): mixed => $field->makeGetUtility()('typo'))->toThrow($exception, $message);
    })->with([
        'a host without the property' => [static fn(): Schema => new RecordMappingHost()->makeSchema(), NoSuchPropertyException::class, 'typo'],
        'no host' => [static fn(): Schema => Schema::make(), RuntimeException::class, 'Schema is not part of LiveComponent'],
    ]);
});

describe('typed readers', function (): void {
    it('casts the state a path leads to as each reader asks, and a blank state to null where the reader is nullable', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn(Get $get): string => implode(', ', [
                var_export($get->value('title'), true),
                var_export($get->string('count'), true),
                var_export($get->integer('count'), true),
                var_export($get->float('ratio'), true),
                var_export($get->boolean('count'), true),
                var_export($get->array('tags'), true),
                $get->date('due')->format('Y-m-d'),
                var_export($get->enum('letter', StringBackedLetter::class), true),
            ]))
            ->components([Text::make('a')]);
        $blank = Fieldset::make()
            ->label(static fn(Get $get): string => var_export([$get->string('remark', isNullable: true), $get->integer('remark', isNullable: true), $get->array('remark', isNullable: true), $get->date('remark', isNullable: true), $get->enum('remark', StringBackedLetter::class, isNullable: true)], true))
            ->components([Text::make('a')]);
        $data = ['title' => 'Draft', 'count' => '3', 'ratio' => '0.5', 'tags' => ['a', 'b'], 'due' => '2026-11-27', 'letter' => 'b', 'remark' => ''];

        expect($this->renderSchemaComponent($fieldset, $data))
            ->toContainElement('legend', "'Draft', '3', 3, 0.5, true, array ( 0 => 'a', 1 => 'b', ), 2026-11-27, \\" . StringBackedLetter::class . '::B')
            ->and($this->renderSchemaComponent($blank, $data))
            ->toContainElement('legend', 'array ( 0 => NULL, 1 => NULL, 2 => NULL, 3 => NULL, 4 => NULL, )');
    });

    it('reads a submitted numeric string as the case of an int-backed enum', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn(Get $get): string => var_export($get->enum('number', IntBackedNumber::class), true))
            ->components([Text::make('a')]);

        expect($this->renderSchemaComponent($fieldset, ['number' => '10']))->toContainElement('legend', '\\' . IntBackedNumber::class . '::Ten');
    });

    it('reads a null state as no case even where the reader is not nullable, and an integer state of a string-backed enum as its digits', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn(Get $get): string => var_export([$get->enum('remark', StringBackedLetter::class), $get->enum('remark', IntBackedNumber::class), $get->enum('digit', StringBackedDigit::class)], true))
            ->components([Text::make('a')]);

        expect($this->renderSchemaComponent($fieldset, ['digit' => 2]))
            ->toContainElement('legend', 'array ( 0 => NULL, 1 => NULL, 2 => \\' . StringBackedDigit::class . '::Two, )');
    });

    it('refuses a state no reader can cast, naming its path', function (string $key, Closure $read, string $message): void {
        $fieldset = Fieldset::make()
            ->label(static fn(Get $get): string => var_export($read($get, $key), true))
            ->components([Text::make('a')]);

        expect(fn(): mixed => $this->renderSchemaComponent($fieldset, ['number' => 'ten', 'tags' => ['a']]))->toThrow(RuntimeError::class, $message);
    })->with([
        'a non-integer string for an int-backed enum' => ['number', static fn(Get $get, string $key): ?IntBackedNumber => $get->enum($key, IntBackedNumber::class), 'The state at [number] must be a backing value of [' . IntBackedNumber::class . ']; the non-integer string [ten] given.'],
        'an array for a string' => ['tags', static fn(Get $get, string $key): string => $get->string($key), 'The state at [tags] must be a scalar; array given.'],
    ]);

    it('tells a filled state from a blank one', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn(Get $get): string => var_export([$get->filled('title'), $get->blank('title'), $get->filled('remark'), $get->blank('remark')], true))
            ->components([Text::make('a')]);

        expect($this->renderSchemaComponent($fieldset, ['title' => 'Draft', 'remark' => '  ']))
            ->toContainElement('legend', 'array ( 0 => true, 1 => false, 2 => false, 3 => true, )');
    });
});

<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Fieldset;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\State\Get;
use Sylament\Tests\Fixtures\Schemas\IntBackedNumber;
use Sylament\Tests\Fixtures\Schemas\ReaderForm;
use Sylament\Tests\Fixtures\Schemas\StringBackedDigit;
use Sylament\Tests\Fixtures\Schemas\StringBackedLetter;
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

describe('typed readers', function (): void {
    it('casts the state a path leads to as each reader asks, and a blank state to null where the reader is nullable', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn (Get $get): string => implode(', ', [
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
            ->label(static fn (Get $get): string => var_export([$get->string('remark', isNullable: true), $get->integer('remark', isNullable: true), $get->array('remark', isNullable: true), $get->date('remark', isNullable: true), $get->enum('remark', StringBackedLetter::class, isNullable: true)], true))
            ->components([Text::make('a')]);
        $data = ['title' => 'Draft', 'count' => '3', 'ratio' => '0.5', 'tags' => ['a', 'b'], 'due' => '2026-11-27', 'letter' => 'b', 'remark' => ''];

        expect($this->renderSchemaComponent($fieldset, $data))
            ->toContainElement('legend', "'Draft', '3', 3, 0.5, true, array ( 0 => 'a', 1 => 'b', ), 2026-11-27, \\" . StringBackedLetter::class . '::B')
            ->and($this->renderSchemaComponent($blank, $data))
            ->toContainElement('legend', 'array ( 0 => NULL, 1 => NULL, 2 => NULL, 3 => NULL, 4 => NULL, )');
    });

    it('reads a submitted numeric string as the case of an int-backed enum', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn (Get $get): string => var_export($get->enum('number', IntBackedNumber::class), true))
            ->components([Text::make('a')]);

        expect($this->renderSchemaComponent($fieldset, ['number' => '10']))->toContainElement('legend', '\\' . IntBackedNumber::class . '::Ten');
    });

    it('reads a null state as no case even where the reader is not nullable, and an integer state of a string-backed enum as its digits', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn (Get $get): string => var_export([$get->enum('remark', StringBackedLetter::class), $get->enum('remark', IntBackedNumber::class), $get->enum('digit', StringBackedDigit::class)], true))
            ->components([Text::make('a')]);

        expect($this->renderSchemaComponent($fieldset, ['digit' => 2]))
            ->toContainElement('legend', 'array ( 0 => NULL, 1 => NULL, 2 => \\' . StringBackedDigit::class . '::Two, )');
    });

    it('refuses a state no reader can cast, naming its path', function (string $key, Closure $read, string $message): void {
        $fieldset = Fieldset::make()
            ->label(static fn (Get $get): string => var_export($read($get, $key), true))
            ->components([Text::make('a')]);

        expect(fn (): mixed => $this->renderSchemaComponent($fieldset, ['number' => 'ten', 'tags' => ['a']]))->toThrow(RuntimeError::class, $message);
    })->with([
        'a non-integer string for an int-backed enum' => ['number', static fn (Get $get, string $key): ?IntBackedNumber => $get->enum($key, IntBackedNumber::class), 'The state at [number] must be a backing value of [' . IntBackedNumber::class . ']; the non-integer string [ten] given.'],
        'an array for a string' => ['tags', static fn (Get $get, string $key): string => $get->string($key), 'The state at [tags] must be a scalar; array given.'],
    ]);

    it('tells a filled state from a blank one', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn (Get $get): string => var_export([$get->filled('title'), $get->blank('title'), $get->filled('remark'), $get->blank('remark')], true))
            ->components([Text::make('a')]);

        expect($this->renderSchemaComponent($fieldset, ['title' => 'Draft', 'remark' => '  ']))
            ->toContainElement('legend', 'array ( 0 => true, 1 => false, 2 => false, 3 => true, )');
    });
});

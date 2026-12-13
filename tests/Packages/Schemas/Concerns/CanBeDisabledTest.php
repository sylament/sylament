<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;

it('disables every component of a disabled schema', function (): void {
    $render = $this->renderSchemaComponent(Group::make([
        Group::make(Schema::make()->disabled()->components([TextInput::make('first'), TextInput::make('second')])),
        TextInput::make('outside'),
    ]));

    expect($render)
        ->toContainElement('input[name="first"][disabled]')
        ->toContainElement('input[name="second"][disabled]')
        ->toContainElement('input[name="outside"]:not([disabled])');
});

it("keeps the fields of a nested disabled schema in the state, where a disabled component drops its fields and a disabled root answers nothing", function (): void {
    $host = $this->validatingRecordMappingHost();
    $schema = $host->mapping(
        TextInput::make('note'),
        Group::make(Schema::make()->disabled()->components([TextInput::make('first')])),
        Section::make('Archived')->disabled()->components([TextInput::make('second')]),
    );
    $host->data = ['note' => 'n', 'first' => 'f', 'second' => 's'];

    expect($schema->getState())->toBe(['note' => 'n', 'first' => 'f'])
        ->and($schema->disabled()->getState())->toBe([]);
});

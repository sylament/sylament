<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Tests\Fixtures\Schemas\OperationForm;
use Sylament\Tests\Fixtures\Schemas\StateForm;

it('disables its control when told, or when the component around it is disabled', function (): void {
    $render = $this->renderSchemaComponent(Group::make([
        TextInput::make('enabled'),
        TextInput::make('locked')->disabled(),
        Section::make('Archived')->disabled()->components([TextInput::make('inherited')]),
    ]));

    expect($render)
        ->toContainElement('input[name="enabled"]:not([disabled])')
        ->toContainElement('input[name="locked"][disabled]')
        ->toContainElement('input[name="inherited"][disabled]');
});

describe('disabledOn', function (): void {
    it('disables a component on the operation it names', function (string $field): void {
        expect($this->createLiveComponent(OperationForm::class, ['operation' => 'create'])->render()->crawler())
            ->toContainElement("input[name=\"{$field}\"]:not([disabled])")
            ->and($this->createLiveComponent(OperationForm::class, ['operation' => 'edit'])->render()->crawler())
            ->toContainElement("input[name=\"{$field}\"][disabled]");
    })->with([
        'a string' => 'disabledByString',
        'an Operation case' => 'disabledByCase',
        'a list' => 'disabledByList',
    ]);

    it('disables a component on its host class under every operation', function (): void {
        foreach (['create', 'edit'] as $operation) {
            expect($this->createLiveComponent(OperationForm::class, ['operation' => $operation])->render()->crawler())
                ->toContainElement('input[name="disabledByHost"][disabled]');
        }
    });
});

describe('saved state', function (): void {
    it('keeps a disabled field out of the saved state, though the client can still write it', function (): void {
        $tester = $this->createLiveComponent(StateForm::class)
            ->fillForm(['locked' => 'Forced', 'title' => 'Kept'])
            ->assertFormSet(['locked' => 'Forced']);

        expect($tester->component()->getSchema('form')->getStateSnapshot())
            ->toHaveKey('title', 'Kept')
            ->not->toHaveKey('locked');
    });
});

describe('state', function (): void {
    it("leaves a disabled component's fields out of the state, and still validates them", function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(
            TextInput::make('order_note'),
            Section::make('Company')->disabled()->components([TextInput::make('company')->required()]),
        );
        $host->data = ['order_note' => 'Call first', 'company' => 'Acme'];

        expect($schema->getState())->toBe(['order_note' => 'Call first']);

        $host->data = ['order_note' => 'Call first', 'company' => ''];

        try {
            $schema->getState();
            $this->fail('The disabled section did not validate its field.');
        } catch (ValidationException $validationException) {
            expect($validationException->getErrors())->toHaveKey('data.company');
        }
    });
});

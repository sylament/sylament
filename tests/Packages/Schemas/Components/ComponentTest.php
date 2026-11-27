<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Fieldset;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Components\View;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Schemas\ClosureForm;
use Sylament\Tests\Fixtures\Schemas\InjectedRepeaterForm;
use Sylament\Tests\Fixtures\Schemas\Record\Memo;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Sylament\Tests\Fixtures\Schemas\TemplateContextForm;

describe('closure injection', function (): void {
    it('hands a closure the component itself, by name or by its class', function (): void {
        $fieldset = Fieldset::make()
            ->id('billing')
            ->label(static fn ($component, Fieldset $fieldset): string => ($component === $fieldset) ? "Fieldset {$fieldset->getId()}" : 'Two components')
            ->components([Text::make('a')]);

        expect($this->renderSchemaComponent($fieldset))->toContainElement('legend', 'Fieldset billing');
    });

    it('hands a closure the state, a reader, the record, the operation and the host by name', function (): void {
        expect($this->createLiveComponent(ClosureForm::class)->render()->crawler())
            ->toContainElement('label', 'State Draft, raw Draft')
            ->toContainElement('label', 'Under Draft')
            ->toContainElement('label', 'By Minutes')
            ->toContainElement('label', 'edit and edit')
            ->toContainElement('label', 'This host');
    });

    it('hands a closure the raw state as it is stored: null where no state path leads, and the empty string a field holds', function (): void {
        $fieldset = Fieldset::make()
            ->label(static fn ($rawState): string => ($rawState === null) ? 'Raw null' : 'Raw ' . get_debug_type($rawState))
            ->components([Text::make('a')]);

        expect($this->renderViewComponent(Schema::make()->components([$fieldset])))->toContainElement('legend', 'Raw null')
            ->and($this->createLiveComponent(ClosureForm::class)->render()->crawler())->toContainElement('label', 'Raw empty string');
    });

    it('evaluates a closure of a component no schema holds, with no operation or record to hand it', function (): void {
        $text = Text::make(static fn ($operation, $context, $record): string => (($operation ?? $context ?? $record) === null) ? 'Detached' : 'Attached');

        expect($this->renderViewComponent($text))->toContainElement(Selectors::TEXT, 'Detached');
    });

    it("hands a field in a repeater item the item's position by name, and a field outside any repeater the first", function (): void {
        expect($this->createLiveComponent(InjectedRepeaterForm::class)->render()->crawler())
            ->toContainElement('label', 'Item 0')
            ->toContainElement('label', 'Item 1')
            ->toContainElement('label', 'Outside 0');
    });

    it('hands a closure a writer by name', function (): void {
        $this->createLiveComponent(ClosureForm::class)
            ->fillForm(['title' => 'Final'])
            ->assertFormSet(['slug' => 'Final slug']);
    });
});

describe('closure injection by type', function (): void {
    it('hands a closure a reader, and the record by its class or an interface it implements', function (): void {
        expect($this->createLiveComponent(ClosureForm::class)->render()->crawler())
            ->toContainElement('label', 'Read Draft')
            ->toContainElement('label', 'Memo Minutes')
            ->toContainElement('label', 'Note Minutes');
    });

    it('hands a closure a writer by its type', function (): void {
        $this->createLiveComponent(ClosureForm::class)
            ->fillForm(['subtitle' => 'Second'])
            ->assertFormSet(['summary' => 'Second summary']);
    });
});

describe('template context', function (): void {
    it("hands its template a reader of its schema's state, the operation and the record", function (): void {
        expect($this->createLiveComponent(TemplateContextForm::class)->render()->crawler())
            ->toContainElement('[data-variable="title"]', 'Draft')
            ->toContainElement('[data-variable="count"]', '3')
            ->toContainElement('[data-variable="operation"]', 'edit')
            ->toContainElement('[data-variable="record"]', 'Minutes');
    });

    it('hands its template the operation a schema no host holds names, none where it names none, and the record it is given', function (): void {
        $view = View::make('@Fixtures/schemas/view-host-context.html.twig')->record(new Memo('Minutes'));

        expect($this->renderViewComponent(Schema::make()->components([$view])))
            ->toContainElement('[data-variable="operation"]', 'none')
            ->toContainElement('[data-variable="record"]', 'Minutes')
            ->and($this->renderViewComponent(Schema::make()->operation('edit')->components([View::make('@Fixtures/schemas/view-host-context.html.twig')])))
            ->toContainElement('[data-variable="operation"]', 'edit');
    });
});

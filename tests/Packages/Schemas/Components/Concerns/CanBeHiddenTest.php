<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Tests\Fixtures\Schemas\OperationForm;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Symfony\Component\DomCrawler\Crawler;

describe('hidden and visible', function (): void {
    it('leaves out of the render a component hidden, or not visible', function (): void {
        $render = $this->renderSchemaComponent(Section::make('Notes')->components([
            Text::make('Shown'),
            Text::make('Hidden')->hidden(),
            Text::make('Not visible')->visible(false),
        ]));

        expect($render)
            ->toContainElement(Selectors::TEXT, 'Shown')
            ->and($render->filter(Selectors::TEXT)->count())->toBe(1);
    });

    it('stays hidden when told both hidden and visible', function (): void {
        $render = $this->renderSchemaComponent(Section::make('Notes')->components([
            Text::make('Shown'),
            Text::make('Both')->hidden()->visible(),
        ]));

        expect($render)
            ->toContainElement(Selectors::TEXT, 'Shown')
            ->and($render->filter(Selectors::TEXT)->count())->toBe(1);
    });
});

describe('state', function (): void {
    it('neither validates nor returns the fields of a hidden component, where a shown one does both', function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(
            TextInput::make('order_note'),
            Section::make('Shipping')->hidden()->components([TextInput::make('street')->required()]),
        );
        $host->data = ['order_note' => 'Leave at door', 'street' => ''];

        expect($schema->getState())->toBe(['order_note' => 'Leave at door']);

        $shownHost = $this->validatingRecordMappingHost();
        $shown = $shownHost->mapping(
            TextInput::make('order_note'),
            Section::make('Shipping')->components([TextInput::make('street')->required()]),
        );
        $shownHost->data = ['order_note' => 'Leave at door', 'street' => ''];

        expect(static fn(): array => $shown->getState())->toThrow(ValidationException::class);
    });

    it("drops a hidden component's field even when the field keeps its state when hidden, unless the component itself does", function (): void {
        $host = $this->validatingRecordMappingHost();
        $dropped = $host->mapping(
            Section::make('Shipping')->hidden()->components([TextInput::make('street')->required()->dehydratedWhenHidden()]),
        );
        $host->data = ['street' => ''];

        expect($dropped->getState())->toBe([]);

        $keptHost = $this->validatingRecordMappingHost();
        $kept = $keptHost->mapping(
            Section::make('Shipping')->hidden()->dehydratedWhenHidden()->components([TextInput::make('street')->required()]),
        );
        $keptHost->data = ['street' => 'Main 1'];

        expect($kept->getState())->toBe(['street' => 'Main 1']);
    });
});

describe('hiddenWhenAllChildComponentsHidden', function (): void {
    it('hides a container whose children are all hidden, and keeps one with a visible child', function (): void {
        $render = $this->renderSchemaComponent(Section::make('Outer')->components([
            Section::make('Emptied')->hiddenWhenAllChildComponentsHidden()->components([
                Text::make('a')->hidden(),
                Text::make('b')->hidden(),
            ]),
            Section::make('Kept')->hiddenWhenAllChildComponentsHidden()->components([
                Text::make('c')->hidden(),
                Text::make('Visible'),
            ]),
        ]));

        expect($render->filter('h3')->each(static fn(Crawler $heading): string => $heading->text()))->toBe(['Kept'])
            ->and($render)->toContainElement(Selectors::TEXT, 'Visible');
    });
});

describe('on operations', function (): void {
    it('hides a component on the operation it names', function (string $field): void {
        expect($this->createLiveComponent(OperationForm::class, ['operation' => 'create'])->render()->crawler())
            ->toContainElement("input[name=\"{$field}\"]")
            ->and($this->createLiveComponent(OperationForm::class, ['operation' => 'edit'])->render()->crawler())
            ->toContainElement('input[name="hiddenByUnknown"]')
            ->not->toContainElement("input[name=\"{$field}\"]");
    })->with([
        'a string' => 'hiddenByString',
        'an Operation case' => 'hiddenByCase',
        'a list' => 'hiddenByList',
    ]);

    it('hides a component on its host class under every operation, and hides nothing on a name that is neither', function (): void {
        foreach (['create', 'edit'] as $operation) {
            expect($this->createLiveComponent(OperationForm::class, ['operation' => $operation])->render()->crawler())
                ->toContainElement('input[name="hiddenByUnknown"]')
                ->not->toContainElement('input[name="hiddenByHost"]');
        }
    });

    it('shows a component only on the operation it names', function (): void {
        expect($this->createLiveComponent(OperationForm::class, ['operation' => 'edit'])->render()->crawler())
            ->toContainElement('input[name="visibleByCase"]')
            ->and($this->createLiveComponent(OperationForm::class, ['operation' => 'create'])->render()->crawler())
            ->toContainElement('input[name="hiddenByUnknown"]')
            ->not->toContainElement('input[name="visibleByCase"]');
    });
});

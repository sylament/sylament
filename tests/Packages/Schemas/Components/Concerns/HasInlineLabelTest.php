<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Forms\Selectors;

describe('inlineLabel', function (): void {
    it("places a label as the component says, else as the nearest container that says, a component's false winning over it", function (): void {
        $render = $this->renderSchemaComponent(Group::make(Schema::make()->inlineLabel()->components([
            Section::make()->components([TextInput::make('inherited'), TextInput::make('own')->inlineLabel(false)]),
            Section::make()->inlineLabel(false)->components([TextInput::make('narrowed'), TextInput::make('widened')->inlineLabel()]),
            TextInput::make('again')->inlineLabel(false)->inlineLabel(null),
        ])));

        expect($render->filter(Selectors::INLINE_LABEL . ' input')->extract(['name']))->toBe(['inherited', 'widened', 'again']);
    });

    it("evaluates a closure against the component it was given to", function (): void {
        $render = $this->renderSchemaComponent(Section::make()->components([
            TextInput::make('short')->inlineLabel(static fn(TextInput $component): bool => $component->getName() === 'short'),
            TextInput::make('long')->inlineLabel(static fn(TextInput $component): bool => $component->getName() === 'short'),
        ]));

        expect($render->filter(Selectors::INLINE_LABEL . ' input')->extract(['name']))->toBe(['short']);
    });

    it('answers its own, or nothing, on a component with no container', function (): void {
        expect(TextInput::make('name')->hasInlineLabel())->toBeNull()
            ->and(TextInput::make('name')->inlineLabel()->hasInlineLabel())->toBeTrue()
            ->and(Checkbox::make('terms')->isInline())->toBeTrue();
    });
});

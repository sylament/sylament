<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Forms\Selectors as FormsSelectors;
use Sylament\Tests\Fixtures\Schemas\Selectors;

describe('fieldWrapperView', function (): void {
    it('wraps the fields of a schema in the wrapper it names, or in the one its parent component names, one level up only', function (): void {
        expect($this->renderSchemaComponent(Group::make(Schema::make()->fieldWrapperView('Schemas:FramedFieldWrapper')->components([TextInput::make('first')]))))
            ->toContainElement(Selectors::framedFieldWrapper('schema.first') . ' input[name="first"]')
            ->not->toContainElement(FormsSelectors::LABEL_COLUMN)
            ->and($this->renderSchemaComponent(Group::make([
                TextInput::make('second'),
                Group::make([TextInput::make('third')]),
            ])->fieldWrapperView('Schemas:FramedFieldWrapper')))
            ->toContainElement(Selectors::framedFieldWrapper('schema.second') . ' input[name="second"]')
            ->toContainElement(FormsSelectors::LABEL_COLUMN . ' label[for="schema.third"]', 'Third')
            ->not->toContainElement(Selectors::framedFieldWrapper('schema.third'));
    });
});

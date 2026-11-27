<?php

declare(strict_types=1);

use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Forms\Selectors as FormsSelectors;
use Sylament\Tests\Fixtures\Schemas\Selectors;

describe('fieldWrapperView', function (): void {
    it("wraps a field in the wrapper it names over its schema's, in its schema's when it names none, and in the field wrapper when neither does", function (): void {
        $render = $this->renderSchemaComponent(Group::make(Schema::make()->fieldWrapperView(FusedGroup::PLAIN_FIELD_WRAPPER_VIEW)->components([
            TextInput::make('first')->fieldWrapperView('Schemas:FramedFieldWrapper'),
            TextInput::make('second'),
        ])));

        expect($render)
            ->toContainElement(Selectors::framedFieldWrapper('schema.first') . ' input[name="first"]')
            ->toContainElement(FormsSelectors::HIDDEN_LABEL . '[for="schema.second"]', 'Second')
            ->not->toContainElement(Selectors::framedFieldWrapper('schema.second'))
            ->and($render->filter(FormsSelectors::LABEL_COLUMN))->toHaveCount(0)
            ->and($this->renderSchemaComponent(TextInput::make('third')))
            ->toContainElement(FormsSelectors::LABEL_COLUMN . ' label[for="schema.third"]', 'Third');
    });
});

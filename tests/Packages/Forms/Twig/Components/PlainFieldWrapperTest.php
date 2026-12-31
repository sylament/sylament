<?php

declare(strict_types=1);

use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\ViewField;
use Sylament\Tests\Fixtures\Forms\Selectors;

describe('plain wrapper', function (): void {
    it('wraps a field a fused group holds in its label, out of view, and its control alone, under the root a validation error scrolls to', function (): void {
        $render = $this->renderSchemaComponent(FusedGroup::make([
            TextInput::make('first')->required()->helperText('Your given name.')->aboveLabel('Above label'),
        ])->key('name'));

        expect($render)
            ->toContainElement(Selectors::FUSED_GROUP . ' ' . Selectors::FIELD_WRAPPER . ' ' . Selectors::HIDDEN_LABEL, 'First')
            ->toContainElement(Selectors::FUSED_GROUP . ' ' . Selectors::FIELD_WRAPPER . ' input[name="first"]')
            ->and($render->filter(Selectors::FUSED_GROUP . ' ' . Selectors::LABEL_COLUMN . ', ' . Selectors::FUSED_GROUP . ' ' . Selectors::REQUIRED_MARK))->toHaveCount(0)
            ->and($render->filter(Selectors::FUSED_GROUP)->text())->toBe('First');
    });
});

it('keeps its stacked shape under an inline label, passing nothing of it to its root', function (): void {
    $render = $this->renderSchemaComponent(FusedGroup::make([TextInput::make('first')])->key('name')->inlineLabel());

    expect($render)
        ->toContainElement(Selectors::INLINE_LABEL . ' ' . Selectors::LABEL_COLUMN)
        ->not->toContainElement(Selectors::FUSED_GROUP . ' ' . Selectors::INLINE_LABEL)
        ->not->toContainElement(Selectors::FUSED_GROUP . ' ' . Selectors::LABEL_COLUMN)
        ->not->toContainElement(Selectors::FUSED_GROUP . ' [inlinelabelverticalalignment]');
});

it("forwards the caller's class to its root beside its own", function (): void {
    $root = $this->renderSchemaComponent(ViewField::make('agree')->template('@Fixtures/forms/ClassedPlainFieldWrapperTag.html.twig'))->filter(Selectors::FIELD_WRAPPER);

    expect($root)->toHaveCount(1)
        ->and($root->attr('class'))->toContain('caller-class')
        ->and($root->attr('class'))->toContain('sy-fo-field');
});

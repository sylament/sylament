<?php

declare(strict_types=1);

use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\TextInput;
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

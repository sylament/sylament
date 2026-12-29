<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Forms\Selectors;

describe('inlineLabel', function (): void {
    it("places labels as a schema says, else as the component it is in says, a schema's false winning over it", function (): void {
        $render = $this->renderSchemaComponent(Group::make([
            Group::make(Schema::make()->components([TextInput::make('inherited')])),
            Group::make(Schema::make()->inlineLabel(static fn(): bool => false)->components([TextInput::make('narrowed')])),
            Group::make(Schema::make()->inlineLabel(false)->inlineLabel(null)->components([TextInput::make('again')])),
        ])->inlineLabel());

        expect($render->filter(Selectors::INLINE_LABEL . ' input')->extract(['name']))->toBe(['inherited', 'again']);
    });
});

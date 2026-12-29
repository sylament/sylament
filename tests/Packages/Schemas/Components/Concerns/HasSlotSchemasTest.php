<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('draws what any of its slots holds inline, an action as a small link and a group small, pushing only the two after slots to the end', function (): void {
    $render = $this->renderSchemaComponent(TextInput::make('name')
        ->aboveLabel(Action::make('aboveLabel'))
        ->belowLabel(Action::make('belowLabel'))
        ->beforeLabel(Action::make('beforeLabel'))
        ->afterLabel(Action::make('afterLabel'))
        ->aboveContent(Action::make('aboveContent'))
        ->belowContent(ActionGroup::make([Action::make('export')])->label('More'))
        ->beforeContent(Action::make('beforeContent'))
        ->afterContent(Action::make('afterContent')));

    $inline = SchemasSelectors::SCHEMA . SupportSelectors::INLINE;

    expect($render)
        ->toContainButtons($inline . SupportSelectors::NO_ALIGN . ' ' . SupportSelectors::SMALL_LINK, ['Above label', 'Before label', 'Below label', 'Above content', 'Before content'])
        ->toContainButtons($inline . SupportSelectors::align('end') . ' ' . SupportSelectors::SMALL_LINK, ['After label', 'After content'])
        ->toContainElement($inline . SupportSelectors::NO_ALIGN . ' ' . SupportSelectors::SMALL_ICON_BUTTON . '[aria-label="More"]');
});

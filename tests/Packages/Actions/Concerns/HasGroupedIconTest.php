<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

use function Sylament\Support\template;

it('shows its grouped icon only as a dropdown item, and only when it has no icon of its own', function (): void {
    expect($this->renderViewComponent(Action::make('save')->groupedIcon('support:heart')->grouped()))->toContainElement(SupportSelectors::DROPDOWN_ITEM, 'HeartSave')
        ->and($this->renderViewComponent(Action::make('save')->groupedIcon('support:heart')))->toContainElement(SupportSelectors::BUTTON, 'Save')
        ->and($this->renderViewComponent(Action::make('save')->icon('support:star')->groupedIcon('support:heart')->grouped()))->toContainElement(SupportSelectors::DROPDOWN_ITEM, 'StarSave');
});

it('renders a grouped icon given as a template', function (): void {
    expect($this->renderViewComponent(Action::make('save')->groupedIcon(template('@Fixtures/actions/templated-icon.html.twig'))->grouped()))
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . ' svg[data-templated-icon]', 'Templated');
});

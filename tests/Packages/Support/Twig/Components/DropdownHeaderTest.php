<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('heads a dropdown panel with its label, after an icon only when given one', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownHeader', ['icon' => 'support:star'], content: 'Content')->crawler())
        ->toContainElement('div' . SupportSelectors::STANDALONE_ROOT . SupportSelectors::DROPDOWN_HEADER, 'StarContent')
        ->toContainElement(SupportSelectors::DROPDOWN_HEADER . ' ' . SupportSelectors::DROPDOWN_HEADER_LABEL, 'Content')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownHeader', ['tag' => 'li'], content: 'Content')->crawler())
        ->toContainElement('li' . SupportSelectors::DROPDOWN_HEADER, 'Content')
        ->not->toContainElement(SupportSelectors::ICON);
});

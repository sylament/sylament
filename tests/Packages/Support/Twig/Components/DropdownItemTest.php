<?php

declare(strict_types=1);

use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('renders a button, and a link to its href when tagged a, in a new tab only when asked for one', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownItem', ['href' => '/orders/1/edit', 'target' => '_blank'], content: 'Edit')->crawler())
        ->toContainElement('button' . SupportSelectors::STANDALONE_ROOT . SupportSelectors::DROPDOWN_ITEM . ':not([href]):not([target])', 'Edit')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['tag' => 'a', 'href' => '/orders/1/edit', 'target' => '_blank'], content: 'Edit')->crawler())
        ->toContainElement('a' . SupportSelectors::STANDALONE_ROOT . SupportSelectors::DROPDOWN_ITEM . '[href="/orders/1/edit"][target="_blank"]', 'Edit')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['tag' => 'a', 'href' => '/orders/1/edit', 'target' => '_self'], content: 'Edit')->crawler())
        ->toContainElement('a' . SupportSelectors::STANDALONE_ROOT . SupportSelectors::DROPDOWN_ITEM . '[href="/orders/1/edit"]:not([target])', 'Edit');
});

it('is a plain button unless typed submit, submitting the form it names, and a link takes no type', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownItem', content: 'Edit')->crawler())
        ->toContainElement('button' . SupportSelectors::DROPDOWN_ITEM . '[type="button"]:not([form])', 'Edit')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['type' => 'submit', 'formId' => 'order-form'], content: 'Save')->crawler())
        ->toContainElement('button' . SupportSelectors::DROPDOWN_ITEM . '[type="submit"][form="order-form"]', 'Save')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['tag' => 'a', 'href' => '/orders/1/edit', 'type' => 'submit', 'formId' => ''], content: 'Edit')->crawler())
        ->toContainElement('a' . SupportSelectors::DROPDOWN_ITEM . ':not([type]):not([form])', 'Edit');
});

it('disables a button with the disabled attribute and a link without it, and marks neither when enabled', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownItem', ['disabled' => true], content: 'Edit')->crawler())
        ->toContainElement('button' . SupportSelectors::DROPDOWN_ITEM . SupportSelectors::DISABLED . '[aria-disabled="true"][disabled]', 'Edit')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['tag' => 'a', 'href' => '/orders/1/edit', 'disabled' => true], content: 'Edit')->crawler())
        ->toContainElement('a' . SupportSelectors::DROPDOWN_ITEM . SupportSelectors::DISABLED . '[aria-disabled="true"]:not([disabled]):not([href])', 'Edit')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', content: 'Edit')->crawler())
        ->toContainElement('button' . SupportSelectors::DROPDOWN_ITEM . ':not(' . SupportSelectors::DISABLED . '):not([aria-disabled]):not([disabled])', 'Edit');
});

it("is gray unless coloured, a palette by name, and a shade map inline beside the caller's style", function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownItem', content: 'Edit')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . SupportSelectors::GRAY . ':not([style])', 'Edit')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['color' => 'danger'], content: 'Delete')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . SupportSelectors::COLORED . SupportSelectors::color('danger'), 'Delete')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['color' => Color::Rose, 'style' => 'width: 2rem'], content: 'Delete')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . SupportSelectors::COLORED . SupportSelectors::palette(Color::Rose[500]) . '[style$="width: 2rem"]', 'Delete');
});

it('draws its icon before its label, at the size it is given, and no icon without one', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownItem', ['icon' => 'support:star'], content: 'Favourite')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM, 'StarFavourite')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['icon' => 'support:star', 'iconSize' => 'lg'], content: 'Favourite')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . ' ' . SupportSelectors::ICON . SupportSelectors::size('lg'), 'Star')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', content: 'Favourite')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM, 'Favourite')
        ->not->toContainElement(SupportSelectors::ICON);
});

it('wraps its label in a label span', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownItem', ['icon' => 'support:star'], content: 'Favourite')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . ' ' . SupportSelectors::DROPDOWN_ITEM_LABEL, 'Favourite');
});

it('draws a badge after its label in the colour it is given, primary by default, its tooltip as the badge title, and none without one', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:DropdownItem', ['badge' => '3', 'badgeTooltip' => 'Drafts waiting'], content: 'Articles')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM, 'Articles 3')
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . ' ' . SupportSelectors::BADGE . SupportSelectors::color('primary') . '[title="Drafts waiting"]', '3')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', ['badge' => '0', 'badgeColor' => 'danger'], content: 'Alerts')->crawler())
        ->toContainElement(SupportSelectors::DROPDOWN_ITEM . ' ' . SupportSelectors::BADGE . SupportSelectors::color('danger') . ':not([title])', '0')
        ->and($this->renderTwigComponent('SylamentSupport:DropdownItem', content: 'Articles')->crawler())
        ->not->toContainElement(SupportSelectors::BADGE);
});

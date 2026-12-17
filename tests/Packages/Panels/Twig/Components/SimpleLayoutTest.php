<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it("holds the skip link and the user menu with its theme switcher in its strip, and the page in a main at the page's width", function (): void {
    $page = $this->visit('/simple-knobs/card-simple-page');
    $strip = $page->filter(Selectors::SIMPLE_LAYOUT . ' .sy-pa-simple-layout-header');

    expect($page->filter(Selectors::SIMPLE_LAYOUT . ' ' . Selectors::SKIP_LINK)->text())->toBe('Skip to content')
        ->and($page->filter(Selectors::SKIP_LINK)->attr('data-turbo'))->toBe('false')
        ->and($strip->filter(Selectors::USER_MENU_TRIGGER))->toHaveCount(1)
        ->and($strip->filter(SupportSelectors::THEME_SWITCHER))->toHaveCount(1)
        ->and($strip->filter('[data-controller~="live"]'))->toHaveCount(0)
        ->and($page->filter(Selectors::contentWidth('2xl') . Selectors::SKIP_LINK_TARGET . ' ' . Selectors::SIMPLE_PAGE))->toHaveCount(1);
});

it('renders its content at the large width when handed no width class', function (): void {
    $layout = $this->renderTwigComponent('SylamentPanels:SimpleLayout', content: 'Signed out.')->crawler();

    expect($layout->filter(Selectors::contentWidth('lg'))->text())->toBe('Signed out.');
});

it("carries on its root only its own class, no attribute named after a layout prop", function (): void {
    $root = $this->visit('/simple-knobs/card-simple-page')->filter('body > ' . Selectors::SIMPLE_LAYOUT)->getNode(0);

    expect(array_map(static fn(object $attribute): string => $attribute->name, iterator_to_array($root?->attributes ?? [], preserve_keys: false)))->toBe(['class']);
});

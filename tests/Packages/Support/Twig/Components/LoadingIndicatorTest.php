<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('draws a spinner hidden from assistive technology', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:LoadingIndicator')->crawler())
        ->toContainElement('svg' . SupportSelectors::STANDALONE_ROOT . '.sy-loading-indicator[aria-hidden="true"]');
});

it('sizes the spinner on its own scale, medium unless sized, and an unknown size not at all', function (): void {
    expect($this->renderTwigComponent('SylamentSupport:LoadingIndicator')->crawler())
        ->toContainElement('.sy-loading-indicator' . SupportSelectors::MEDIUM . ':not(' . SupportSelectors::ICON . ')')
        ->and($this->renderTwigComponent('SylamentSupport:LoadingIndicator', ['size' => '2xl'])->crawler())
        ->toContainElement('.sy-loading-indicator' . SupportSelectors::size('2xl'))
        ->and($this->renderTwigComponent('SylamentSupport:LoadingIndicator', ['size' => 'huge'])->crawler())
        ->toContainElement('.sy-loading-indicator' . SupportSelectors::UNSIZED);
});

it("draws an application's spinner in place of the default once the application aliases the contract to it, with the size class kept", function (): void {
    expect($this->renderTwigComponent('SylamentSupport:LoadingIndicator', ['size' => 'sm', 'class' => 'table-loading'])->crawler())
        ->toContainElement('svg.sy-loading-indicator')
        ->not->toContainElement('[data-fixture-spinner]');

    $this::bootKernel(['environment' => 'aliased_loading_indicator']);

    expect($this->renderTwigComponent('SylamentSupport:LoadingIndicator', ['size' => 'sm', 'class' => 'table-loading'])->crawler())
        ->toContainElement('span[data-fixture-spinner="dots"].sy-loading-indicator' . SupportSelectors::size('sm') . '.table-loading')
        ->not->toContainElement('svg');
});

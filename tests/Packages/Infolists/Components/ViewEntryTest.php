<?php

declare(strict_types=1);

use Sylament\Infolists\Components\ViewEntry;
use Sylament\Tests\Fixtures\Entity\CabinetDrawer;
use Sylament\Tests\Fixtures\Infolists\BareViewEntry;
use Sylament\Tests\Fixtures\Infolists\Selectors;

it("shows the record's value under its label through the wrapper its template opens, and only what its template prints", function (): void {
    $wrapped = $this->renderEntry(ViewEntry::make('label')->template('@Fixtures/infolists/plain.html.twig'), new CabinetDrawer('Top'));
    $unwrapped = $this->renderEntry(ViewEntry::make('label')->template('@Fixtures/infolists/unwrapped.html.twig'), new CabinetDrawer('Top'));

    expect($wrapped)
        ->toContainElement(Selectors::LABEL, 'Label')
        ->toContainElement(Selectors::CONTENT, 'Top')
        ->and($unwrapped)
        ->toContainElement('strong', 'Top')
        ->not->toContainElement(Selectors::ENTRY);
});

it('refuses to render without a template, naming its class and the fix', function (string $class): void {
    expect(fn(): mixed => $this->renderViewComponent($class::make('label')))
        ->toThrow(LogicException::class, "The [{$class}] entry has no template. Call template() on it, or declare a \$template property on a subclass.");
})->with([
    'ViewEntry' => [ViewEntry::class],
    'a subclass' => [BareViewEntry::class],
]);

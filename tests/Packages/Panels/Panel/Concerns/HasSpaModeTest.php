<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\Selectors;

it('refuses spa() naming symfony/ux-turbo when the Turbo bundle is missing, only where the condition holds', function (): void {
    $withoutTurbo = fn (): Panel => new class extends Panel {
        protected function getTurboBundleClass(): string
        {
            return 'Symfony\UX\Turbo\MissingTurboBundle';
        }
    };

    expect(fn (): bool => $withoutTurbo()->id('spa-missing')->spa()->hasSpaMode())
        ->toThrow(LogicException::class, 'Panel [spa-missing] calls spa(), which needs the suggested symfony/ux-turbo package: run `composer require symfony/ux-turbo`.')
        ->and(fn (): bool => $withoutTurbo()->id('spa-missing-closure')->spa(static fn (): bool => true)->hasSpaMode())
        ->toThrow(LogicException::class, 'symfony/ux-turbo')
        ->and($withoutTurbo()->id('spa-missing-off')->hasSpaMode())->toBeFalse()
        ->and($withoutTurbo()->id('spa-missing-closure-off')->spa(static fn (): bool => false)->hasSpaMode())->toBeFalse()
        ->and(Panel::make()->id('spa-installed')->spa()->hasSpaMode())->toBeTrue();
});

it('keeps the global search, its query and results, across a Drive visit with a fixed id and the permanent flag, in the topbar and in the sidebar, and only in a spa() panel', function (): void {
    $search = fn (string $uri, string $within = ''): array => $this->visit($uri)->filter(mb_trim($within . ' ' . Selectors::GLOBAL_SEARCH))->extract(['id', 'data-turbo-permanent']);

    expect($search('/spa/articles', Selectors::LIVE_TOPBAR))->toBe([['sy-pa-global-search', '']])
        ->and($search('/spa-prefetching/articles', Selectors::LIVE_SIDEBAR))->toBe([['sy-pa-global-search', '']])
        ->and($this->visit('/search/articles')->filter(Selectors::GLOBAL_SEARCH . '[data-turbo-permanent]'))->toHaveCount(0)
        ->and($search('/search/articles')[0][0])->toStartWith('live-');
});

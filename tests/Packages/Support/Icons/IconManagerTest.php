<?php

declare(strict_types=1);

use Sylament\Support\Configuration\NullCurrentOverrides;
use Sylament\Support\Icons\IconManager;
use Sylament\Tests\Fixtures\Support\SwitchableOverrides;
use Symfony\UX\Icons\UXIconsBundle;

it('resolves an alias to the icon registered for it last, keeping the aliases a later registration leaves out', function (): void {
    $icons = $this::getContainer()->get(IconManager::class);
    $icons->register(['support.favorite' => 'support:heart', 'support.rated' => 'support:heart']);
    $icons->register(['support.rated' => 'support:star-lg']);

    expect($this->renderTwigComponent('SylamentSupport:Icon', ['icon' => 'support:star', 'alias' => 'support.rated'])->crawler())
        ->toContainElement('svg', 'Star, large')
        ->and($this->renderTwigComponent('SylamentSupport:Icon', ['icon' => 'support:star', 'alias' => 'support.favorite'])->crawler())
        ->toContainElement('svg', 'Heart');
});

it("answers the current scope's icon over the registered one per alias, the first alias either names winning", function (): void {
    $icons = new IconManager(renderer: null, currentOverrides: new SwitchableOverrides(scopeKey: 'panel:a', icons: ['support.rated' => 'support:star-lg']));
    $icons->register(['support.rated' => 'support:heart', 'support.favorite' => 'support:heart']);

    expect($icons->resolve('support.rated'))->toBe('support:star-lg')
        ->and($icons->resolve(['support.favorite', 'support.rated']))->toBe('support:heart')
        ->and($icons->resolve('support.missing'))->toBeNull();
});

it('refuses to render an icon without a renderer, naming the UX Icons bundle', function (): void {
    expect(fn(): string => new IconManager(renderer: null, currentOverrides: new NullCurrentOverrides())->renderIcon('support:star'))
        ->toThrow(LogicException::class, 'Icon rendering requires symfony/ux-icons; register "' . UXIconsBundle::class . '" in your kernel.');
});

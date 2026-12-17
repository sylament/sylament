<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Routing\Loader\PhpFileLoader;

it('is a login panel only once login() names an action, under the slug it is given', function (): void {
    $panel = Panel::make()->id('plain');

    expect($panel->hasLogin())->toBeFalse()
        ->and($panel->getLoginUrl())->toBeNull()
        ->and($panel->getLogoutUrl())->toBeNull()
        ->and($panel->getLoginRouteSlug())->toBe('/login')
        ->and($panel->login()->hasLogin())->toBeTrue()
        ->and($panel->loginRouteSlug('sign-in')->getLoginRouteSlug())->toBe('/sign-in');
});

it('hides a password reveal switch only when the panel turns it off', function (): void {
    $panel = Panel::make();

    expect($panel->arePasswordsRevealable())->toBeTrue()
        ->and($panel->revealablePasswords(false)->arePasswordsRevealable())->toBeFalse();
});

it('throws naming security-bundle for a login panel without SecurityBundle', function (): void {
    $provider = new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel->id('login-less')->path('login-less')->login();
        }
    };

    $routeFileLoader = $this::getContainer()->get('routing.loader.php');
    $environment = $this::getContainer()->getParameter('kernel.environment');

    expect($routeFileLoader)->toBeInstanceOf(PhpFileLoader::class)
        ->and(fn(): mixed => new PanelRouteLoader(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([])), $routeFileLoader, $environment, hasSecurityBundle: false)())
            ->toThrow(LogicException::class, 'Panel "login-less" calls login(), which signs in through SecurityBundle: install symfony/security-bundle');
});

<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Pages\Login;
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

it("mounts a login panel's login page on GET and POST and its logout on POST alone, and no routes for a panel without login()", function (): void {
    $routes = $this::getContainer()->get('router')->getRouteCollection();

    $login = $routes->get('sylament.signin-desk.auth.login');
    $logout = $routes->get('sylament.signin-desk.auth.logout');

    expect($login?->getPath())->toBe('/signin-desk/login')
        ->and($login?->getMethods())->toBe(['GET', 'POST'])
        ->and($login?->getDefault('_sylament_page'))->toBe(Login::class)
        ->and($logout?->getPath())->toBe('/signin-desk/logout')
        ->and($logout?->getMethods())->toBe(['POST'])
        ->and($routes->get('sylament.pages.auth.login'))->toBeNull()
        ->and($routes->get('sylament.pages.auth.logout'))->toBeNull();
});

it('refuses a login action that is a Closure, which a cached route cannot keep', function (): void {
    $provider = new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel->id('closure-login')->path('closure-login')->login(static fn(): null => null);
        }
    };

    $routeFileLoader = $this::getContainer()->get('routing.loader.php');
    $environment = $this::getContainer()->getParameter('kernel.environment');

    expect(fn(): mixed => new PanelRouteLoader(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([])), $routeFileLoader, $environment)())
        ->toThrow(LogicException::class, 'The login() action of panel "closure-login" has to name a page class or a controller');
});

<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Pages\Login;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountServicesProbe;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierFolioResource;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Routing\Loader\PhpFileLoader;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

it('has no login or logout URL without login()', function (): void {
    $panel = Panel::make()->id('plain');

    expect($panel->hasLogin())->toBeFalse()
        ->and($panel->getLoginUrl())->toBeNull()
        ->and($panel->getLogoutUrl())->toBeNull();
});

it('answers null for the URL of a page the panel does not offer', function (): void {
    $panel = Panel::make()->id('plain');

    expect($panel->getRegistrationUrl())->toBeNull()
        ->and($panel->getRequestPasswordResetUrl())->toBeNull()
        ->and($panel->getEmailVerificationPromptUrl())->toBeNull()
        ->and($panel->getProfileUrl())->toBeNull();
});

it('signs the link it builds for a user', function (Closure $build, string $path, array $query, array $version): void {
    $this->seed($ada = new Account('ada@example.com', 'hash', 'Ada'));
    $link = $build($this::getContainer()->get(PanelRegistry::class)->get('account-desk'), $ada);

    parse_str((string) parse_url($link, PHP_URL_QUERY), $parameters);

    expect($link)->toStartWith("http://localhost/account-desk/{$path}?")
        ->and(array_diff_key($parameters, ['_expiration' => true, '_hash' => true]))->toBe($query)
        ->and($this::getContainer()->get(AccountServicesProbe::class)->links->isValid($link, ...$version))->toBeTrue();
})->with([
    'to set a new password' => [
        static fn(Panel $panel, Account $user): string => $panel->getResetPasswordUrl($user),
        'password-reset/reset',
        ['email' => 'ada@example.com'],
        ['ada@example.com', 'hash'],
    ],
    'to verify the address' => [
        static fn(Panel $panel, Account $user): string => $panel->getVerifyEmailUrl($user),
        'email-verification/verify',
        [],
        ['1', 'ada@example.com'],
    ],
    'to change the address' => [
        static fn(Panel $panel, Account $user): string => $panel->getVerifyEmailChangeUrl($user, 'ada+new@example.com'),
        'email-change-verification/verify',
        ['email' => 'ada+new@example.com'],
        ['1', 'ada@example.com'],
    ],
    'to block the change' => [
        static fn(Panel $panel, Account $user): string => $panel->getBlockEmailChangeVerificationUrl($user, 'ada+new@example.com', 'fingerprint'),
        'email-change-verification/verify/block',
        ['email' => 'ada+new@example.com', 'previousEmail' => 'ada@example.com', 'verification' => 'fingerprint'],
        ['1'],
    ],
]);

it("generates a login panel's login and logout URLs, and mounts the login page at a custom slug", function (): void {
    $panels = $this::getContainer()->get(PanelRegistry::class);
    $client = $this::getContainer()->get('test.client');

    expect($panels->get('signin-desk')?->getLoginUrl())->toEndWith('/signin-desk/login')
        ->and($panels->get('signin-desk')?->getLogoutUrl())->toEndWith('/signin-desk/logout')
        ->and($panels->get('slug-desk')?->getLoginUrl())->toEndWith('/slug-desk/sign-in');

    $client->request('GET', '/slug-desk/sign-in');

    expect($client->getResponse()->getStatusCode())->toBe(200);
});

it("answers the logout URL of the request's firewall, a route other than the panel's own included, and the panel's own route where no request or no logout of the firewall names one", function (): void {
    $panels = $this::getContainer()->get(PanelRegistry::class);
    $stack = $this::getContainer()->get('request_stack');
    $logoutUrlDuring = function (string $panelId, string $path) use ($panels, $stack): ?string {
        $request = Request::create($path);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack->push($request);

        try {
            return $panels->get($panelId)?->getLogoutUrl();
        } finally {
            $stack->pop();
        }
    };

    expect($panels->get('exit-desk')?->getLogoutUrl())->toBe('http://localhost/exit-desk/logout')
        ->and($logoutUrlDuring('exit-desk', '/exit-desk'))->toMatch('~^http://localhost/exit-desk/sign-out\?_csrf_token=[^&]+$~')
        ->and($logoutUrlDuring('plain-desk', '/plain-desk'))->toBe('http://localhost/plain-desk/logout');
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

it('refuses a routes() closure that answers GET where the login page is mounted', function (): void {
    $provider = new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel->id('login-clash')->path('login-clash')->login()->routes(static function (RoutingConfigurator $routes): void {
                $routes->add('mine', '/login')->controller('report');
            });
        }
    };

    $routeFileLoader = $this::getContainer()->get('routing.loader.php');
    $environment = $this::getContainer()->getParameter('kernel.environment');

    expect(fn(): mixed => new PanelRouteLoader(new PanelRegistry([$provider]), new ResourceRegistry(new ServiceLocator([])), $routeFileLoader, $environment)())
        ->toThrow(LogicException::class, 'answers GET at "/login-clash/login", where the login page is mounted');
});

describe('strict', function (): void {
    it("makes the resources it serves throw for an ability no voter answers, and no other panel's", function (): void {
        $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken(new User('ada', ['ROLE_EDITOR']), 'main', ['ROLE_EDITOR']));
        $requests = $this::getContainer()->get('request_stack');
        $folios = $this::getContainer()->get(ResourceRegistry::class)->get(ListedDossierFolioResource::class);
        $folio = new Folio('Margin', owner: 'ada');

        $requests->push(new Request(attributes: ['_sylament_panel' => 'authorization-desk']));
        $inLaxPanel = $folios->canDelete($folio);
        $requests->push(new Request(attributes: ['_sylament_panel' => 'strict-authorization-desk']));

        expect($inLaxPanel)->toBeTrue()
            ->and(fn(): bool => $folios->canDelete($folio))->toThrow(LogicException::class, 'Strict authorization mode is enabled');
    });
});

<?php

declare(strict_types=1);

use Sylament\Panels\Checks\RequestAccess;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Support\Checks\SourceUnavailable;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\HttpFoundation\RequestMatcher\IpsRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\Router;

it('reads whether the application names the hosts it answers', function (array|string|null $hosts, bool $trusted): void {
    $project = WorkerDirectory::path() . '/storage/panel-check-context';
    $this->writeCheckProject($project);

    expect($this::panelCheckContext($project, trustedHosts: $hosts)->hasTrustedHosts())->toBe($trusted);
})->with([
    'none' => [[], false],
    'an empty environment variable' => ['', false],
    'an unset environment variable' => [null, false],
    'a list' => [['^example\.com$'], true],
    'one pattern' => ['^example\.com$', true],
    'a list of empty environment variables, whose patterns match every host' => [['', ''], false],
    'one empty pattern beside a named host' => [['^example\.com$', ''], false],
    'an environment variable that lists an empty pattern' => ['^example\.com$,', false],
    'an environment variable that lists two hosts' => ['^example\.com$,^example\.org$', true],
]);

it('reads the panels before the routes, so a provider that throws is one failure and never also a routing one', function (): void {
    $project = WorkerDirectory::path() . '/storage/panel-check-context';
    $this->writeCheckProject($project);
    $context = $this::panelCheckContext($project, panelRegistry: new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            throw new RuntimeException('The admin provider is broken.');
        }
    }]));

    expect(fn() => $context->getRoutes())->toThrow(SourceUnavailable::class, 'The panels could not be built: The admin provider is broken.');
});

it('reports a route loader that throws as the routes failing, from the context a check probes a request on', function (): void {
    $context = $this::securityCheckContext(router: new Router(new ClosureLoader(), static fn(): never => throw new RuntimeException('The routes are broken.')));

    expect(fn(): ?RequestAccess => $context->getRequestAccess('GET', '/gated-desk/ledger-page'))->toThrow(SourceUnavailable::class, 'The routes could not be loaded: The routes are broken.');
});

describe('request access', function (): void {
    it('reads the firewall and the first rule that match a request', function (string $method, string $path, string $firewall, ?array $attributes): void {
        $access = $this::securityCheckContext()->getRequestAccess($method, $path);

        expect($access)->toBeInstanceOf(RequestAccess::class)
            ->and($access->firewall)->toBe($firewall)
            ->and($access->isSecured)->toBeTrue()
            ->and($access->attributes)->toBe($attributes);
    })->with([
        'the public login page' => ['GET', '/signin-desk/login', 'signin_desk', ['PUBLIC_ACCESS']],
        'a page under the first prefix rule' => ['GET', '/signin-desk/secure', 'signin_desk', ['IS_AUTHENTICATED_FULLY']],
        'a page under a panel-wide rule' => ['GET', '/gated-desk/ledger-page', 'main', ['ROLE_ADMIN']],
        'a live request of that page' => ['POST', '/gated-desk/ledger-page/_live/component/get', 'main', ['ROLE_ADMIN']],
        'a path no rule covers' => ['GET', '/nobody-covers-this', 'main', null],
    ]);

    it('matches a request through the router first, so a fabricated live request is answered by the live route', function (): void {
        $context = $this::securityCheckContext(rules: [$this::routeAccessRule('^' . SylamentPanelsBundle::LIVE_ROUTE . '$', 'ROLE_LIVE')]);

        expect($context->getRequestAccess('POST', '/gated-desk/ledger-page/_live/component/get')?->attributes)->toBe(['ROLE_LIVE'])
            ->and($context->getRequestAccess('GET', '/gated-desk/ledger-page')?->attributes)->toBe(['ROLE_ADMIN']);
    });

    it('matches a request on the host it names', function (): void {
        $context = $this::securityCheckContext(rules: [$this::routeAccessRule('^sylament\.root-desk\.', 'ROLE_HOSTED')]);

        expect($context->getRequestAccess('GET', '/', 'root-desk.localhost')?->attributes)->toBe(['ROLE_HOSTED'])
            ->and($context->getRequestAccess('GET', '/')?->attributes)->not->toBe(['ROLE_HOSTED']);
    });

    it('probes as a client of the documentation range, which no ips rule of an application names', function (): void {
        $context = $this::securityCheckContext(rules: [$this::accessRule('ROLE_LOCAL', new IpsRequestMatcher(['127.0.0.1', '::1']))]);

        expect($context->getRequestAccess('GET', '/gated-desk/ledger-page')?->attributes)->toBe(['ROLE_ADMIN']);
    });

    it('reads a rule an allow_if expression decides as unknown to a guest', function (): void {
        $expression = new class implements Stringable {
            public function __toString(): string
            {
                return 'is_granted("ROLE_ADMIN")';
            }
        };
        $access = $this::securityCheckContext(rules: [$this::accessRule($expression, new PathRequestMatcher('^/gated-desk'))])->getRequestAccess('GET', '/gated-desk/ledger-page');

        expect($access?->attributes)->toBe(['allow_if is_granted("ROLE_ADMIN")'])
            ->and($access?->isOpenToGuests())->toBeNull();
    });

    it('answers the routes the router holds under a name of the panel, an alias resolved, and none whose name only begins with it', function (): void {
        $context = $this::securityCheckContext();
        $panel = $this::getContainer()->get(PanelRegistry::class)->get('plain-desk');
        $paths = [
            ...array_map(static fn(Route $route): string => $route->getPath(), $context->getPanelRoutes($panel, 'auth.login')),
            ...array_map(static fn(Route $route): string => $route->getPath(), $context->getPanelRoutes($panel, 'home')),
            ...array_map(static fn(Route $route): string => $route->getPath(), $context->getPanelRoutes($panel, 'nothing')),
            ...array_map(static fn(Route $route): string => $route->getPath(), $context->getPanelRoutes($panel, 'auth')),
        ];

        expect($paths)->toBe(['/plain-desk/login', '/plain-desk']);
    });

    it("answers a localized import's route, an alias resolved, under each locale it carries", function (): void {
        $this::bootKernel(['environment' => 'localized_panel_routes']);

        $panel = $this::getContainer()->get(PanelRegistry::class)->get('plain-desk');
        $paths = array_map(static fn(Route $route): string => $route->getPath(), $this::securityCheckContext()->getPanelRoutes($panel, 'home'));

        expect($paths)->toBe(['/en/plain-desk', '/fr/plain-desk']);
    });

    it("answers the URLs a firewall's path option stands for, each route under a name or a path on the host given", function (): void {
        $context = $this::securityCheckContext();

        expect($context->getFirewallPathUrls('sylament.exit-desk.sign-out'))->toBe([['path' => '/exit-desk/sign-out', 'host' => null]])
            ->and($context->getFirewallPathUrls('/desk/sign-out', 'desk.example.test'))->toBe([['path' => '/desk/sign-out', 'host' => 'desk.example.test']])
            ->and($context->getFirewallPathUrls('sylament.exit-desk'))->toBe([]);
    });

    it("answers the authenticators of the firewall that matches, none where none does", function (): void {
        expect($this::securityCheckContext()->getFirewallAuthenticators('/account-desk/login', null))->toContain('form_login')->not->toContain('login_throttling')
            ->and($this::securityCheckContext(security: $this::securityWithoutFirewall())->getFirewallAuthenticators('/account-desk/login', null))->toBe([]);
    });

    it("answers the class of the entity provider of a path's firewall, and null for any other provider", function (): void {
        $context = $this::securityCheckContext();

        expect($context->getFirewallUserClass('/account-desk/register', null))->toBe(Account::class)
            ->and($context->getFirewallUserClass('/signin-desk/login', null))->toBeNull()
            ->and($this::securityCheckContext(security: $this::securityWithoutFirewall())->getFirewallUserClass('/account-desk/register', null))->toBeNull();
    });

    it('answers null where the kernel wires no security', function (): void {
        expect($this::securityCheckContext(withSecurity: false)->getRequestAccess('GET', '/gated-desk/ledger-page'))->toBeNull();
    });

    it('answers a guest question per rule', function (string $path, ?bool $open): void {
        expect($this::securityCheckContext()->getRequestAccess('GET', $path)?->isOpenToGuests())->toBe($open);
    })->with([
        'public' => ['/signin-desk/login', true],
        'unruled' => ['/nobody-covers-this', true],
        'a role' => ['/gated-desk/ledger-page', false],
        'an authentication level' => ['/signin-desk/secure', false],
    ]);

    it('fills the placeholders of a route with their defaults or a sample the requirements accept', function (): void {
        $context = $this::securityCheckContext();

        expect($context->getSamplePath(new Route('/gardens/{record}/edit')))->toBe('/gardens/1/edit')
            ->and($context->getSamplePath(new Route('/{_live_component}/{_live_action}', ['_live_action' => 'get'])))->toBe('/1/get')
            ->and($context->getSamplePath(new Route('/gardens/{record}', requirements: ['record' => '[A-Z]{3}'])))->toBeNull();
    });
});

<?php

declare(strict_types=1);

use Sylament\Panels\Checks\PanelAccessRuleCheck;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\DomainDeskPanelProvider;
use Sylament\Tests\Fixtures\Panels\SignInDesk\DeskHomePage;
use Symfony\Component\HttpFoundation\RequestMatcher\HostRequestMatcher;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(string $panelId, bool $withSecurity = true, AccessMapInterface ...$rules): array => array_values(array_filter(
        $this::securityFindings(new PanelAccessRuleCheck(), withSecurity: $withSecurity, rules: array_values($rules)),
        static fn(Finding $finding): bool => str_contains($finding->message, sprintf('Panel "%s"', $panelId)),
    ));
    // A registry of one panel of the case's own, and a router over the routes it loads, as an import may change them.
    $this->routed = function (Closure $configure, ?Closure $import = null): array {
        $panels = new PanelRegistry([new class ($configure) extends PanelProvider {
            public function __construct(private readonly Closure $configure) {}

            public function panel(Panel $panel): Panel
            {
                return ($this->configure)($panel);
            }
        }]);
        $routes = $this->loadPanelRoutes($panels, $this::getContainer()->get(ResourceRegistry::class));
        $import?->__invoke($routes);

        return [$panels, new Router(new ClosureLoader(), static fn(): RouteCollection => $routes)];
    };
});

it("finds nothing in the fixture's sign-in desk, whose home page a rule covers", function (): void {
    expect(($this->check)('signin-desk'))->toBe([]);
});

it('warns of a panel without login() alike, and says when to leave it', function (): void {
    $findings = ($this->check)('nested');

    expect(($this->check)('gated-desk'))->toBe([])
        ->and($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('Panel "nested"', '/nested', 'no access_control rule')
        ->and($findings[0]->fix)->toContain('^/nested', 'Leave the warning only for a panel that is public on purpose');
});

it('warns of a panel whose home URL no firewall secures, and names that as the cause though a rule matches the URL', function (): void {
    $findings = array_values(array_filter(
        $this::securityFindings(new PanelAccessRuleCheck(), rules: [$this::pathAccessRule('^/plain-desk', 'ROLE_USER')], security: $this::securityWithoutFirewall()),
        static fn(Finding $finding): bool => str_contains($finding->message, 'Panel "plain-desk"'),
    ));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('no firewall covers its home URL, /plain-desk', 'no access_control rule applies there')
        ->and($findings[0]->fix)->toContain('firewall', '^/plain-desk')->not->toContain('PUBLIC_ACCESS');
});

it('warns of a login() panel whose home URL no access_control rule covers, and says what a host or ips rule leaves open', function (): void {
    $findings = ($this->check)('plain-desk');

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('Panel "plain-desk"', '/plain-desk', 'no access_control rule')
        ->and($findings[0]->fix)->toContain('^/plain-desk', 'a rule on host or ips leaves it open on every other host or to every other address');
});

it('finds nothing once a rule covers the home URL, one that opens the panel on purpose included', function (string $attribute): void {
    expect(($this->check)('plain-desk', true, $this::pathAccessRule('^/plain-desk', $attribute)))->toBe([]);
})->with(['ROLE_USER', 'PUBLIC_ACCESS']);

it('judges the home URL the routes are imported with, under a prefix', function (): void {
    $this::bootKernel(['environment' => 'prefixed_panel_routes']);

    $findings = ($this->check)('plain-desk');

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('/en/plain-desk')
        ->and($findings[0]->fix)->toContain('^/en/plain-desk');
});

it('judges the home URL on the domain the panel is served on, so a rule on that host covers it', function (): void {
    $panels = new PanelRegistry([new DomainDeskPanelProvider()]);
    $router = new Router(new ClosureLoader(), fn(): RouteCollection => $this->loadPanelRoutes($panels, $this::getContainer()->get(ResourceRegistry::class)));
    $findings = fn(AccessMapInterface ...$rules): array => $this::securityFindings(new PanelAccessRuleCheck(), $panels, rules: array_values($rules), router: $router);

    expect($findings())->toHaveCount(1)
        ->and($findings($this::accessRule('ROLE_ADMIN', new HostRequestMatcher('^desk\\.example\\.test$'))))->toBe([]);
});

it('judges the home URL on each domain the panel is served on, naming the one a rule leaves open', function (): void {
    [$panels, $router] = ($this->routed)(static fn(Panel $panel): Panel => $panel->id('twin-desk')->path('twin-desk')->domains(['a.example.test', 'b.example.test'])->pages([DeskHomePage::class]));

    $findings = $this::securityFindings(new PanelAccessRuleCheck(), $panels, rules: [$this::accessRule('ROLE_ADMIN', new HostRequestMatcher('^a\\.example\\.test$'))], router: $router);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('b.example.test/twin-desk');
});

it('judges a home URL imported under a locale placeholder, and asks for a rule that holds for every locale', function (): void {
    [$panels, $router] = ($this->routed)(
        static fn(Panel $panel): Panel => $panel->id('tongue-desk')->path('tongue-desk')->pages([DeskHomePage::class]),
        static fn(RouteCollection $routes) => $routes->addPrefix('/{_locale}', requirements: ['_locale' => 'en|fr']),
    );

    $findings = $this::securityFindings(new PanelAccessRuleCheck(), $panels, router: $router);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('/en/tongue-desk')
        ->and($findings[0]->fix)->toContain('{ path: ^/[^/]+/tongue-desk, roles: ROLE_USER }');
});

it('judges every locale the import lists, and one its requirement describes', function (string $requirement, ?string $rule, ?string $path): void {
    [$panels, $router] = ($this->routed)(
        static fn(Panel $panel): Panel => $panel->id('tongue-desk')->path('tongue-desk')->pages([DeskHomePage::class]),
        static fn(RouteCollection $routes) => $routes->addPrefix('/{_locale}', requirements: ['_locale' => $requirement]),
    );

    $findings = $this::securityFindings(new PanelAccessRuleCheck(), $panels, rules: $rule === null ? [] : [$this::pathAccessRule($rule, 'ROLE_ADMIN')], router: $router);

    expect(array_map(static fn(Finding $finding): bool => str_contains($finding->message, (string) $path), $findings))->toBe($path === null ? [] : [true]);
})->with([
    'the locale a rule leaves out' => ['en|sk', '^/en/', 'home URL, /sk/tongue-desk'],
    'a group of locales' => ['(?:en|sk)', null, 'home URL, /en/tongue-desk'],
    'a pattern' => ['[a-z]{2}', null, 'home URL, /en/tongue-desk'],
    'a pattern no sample meets' => ['x-[0-9]{3}', null, 'could not be judged'],
    'every locale covered' => ['en|sk', '^/[^/]+/tongue-desk', null],
]);

it('ends the PUBLIC_ACCESS rule it offers where the path of the panel ends, so it opens no path beside it', function (): void {
    expect(($this->check)('plain-desk')[0]->fix)->toContain('{ path: ^/plain-desk(?:/|$), roles: PUBLIC_ACCESS } listed after every narrower rule');
});

it('warns of each panel without login() where no SecurityBundle can restrict it', function (): void {
    $findings = ($this->check)('nested', false);

    expect(($this->check)('plain-desk', false))->toBe([])
        ->and($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('SecurityBundle is not registered')
        ->and($findings[0]->fix)->toContain('composer require symfony/security-bundle');
});

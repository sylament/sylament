<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LiveRuleParityCheck;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\SignInDesk\DeskHomePage;
use Symfony\Component\HttpFoundation\RequestMatcher\MethodRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(AccessMapInterface ...$rules): array => $this::securityFindings(new LiveRuleParityCheck(), rules: array_values($rules));
});

it("stays silent on the fixture kernel's prefix rules, which hold for a page's live requests as for its page", function (): void {
    expect(($this->check)())->toBe([]);
});

it('reports a page rule anchored with $, which the live URL under the page never matches', function (): void {
    $findings = ($this->check)($this::pathAccessRule('^/gated-desk/ledger-page$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('panel "gated-desk"', 'GET /gated-desk/ledger-page', 'ROLE_SUPER', 'POST /gated-desk/ledger-page/_live/', 'ROLE_ADMIN')
        ->and($findings[0]->fix)->toContain('End its path pattern with (?:/_live/|$)', '^/gated-desk/ledger-page(?:/_live/|$)');
});

it("reports a rule keyed on a page's route, which its live requests carry the live route's name instead of", function (): void {
    $findings = ($this->check)($this::routeAccessRule('^sylament\.gated-desk\.pages\.tally-page$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('GET /gated-desk/tally-page', 'ROLE_SUPER', 'ROLE_ADMIN');
});

it("reports a rule keyed on the live route, which only a page's live requests are matched to", function (): void {
    $findings = ($this->check)($this::routeAccessRule('^' . SylamentPanelsBundle::LIVE_ROUTE . '$', 'ROLE_SUPER'));

    expect($findings)->not->toBe([])
        ->and(array_map(static fn(Finding $finding): bool => str_contains($finding->message, 'POST /gated-desk/ledger-page/_live/component/get asks for ROLE_SUPER, '), $findings))->toContain(true);
});

it("matches the page's route on the host the panel is served on, so a rule keyed on it is judged for that host", function (): void {
    $routes = $this::getContainer()->get('router')->getRouteCollection()->all();
    $names = array_keys(array_filter($routes, static fn(Route $route): bool => $route->getDefault('_sylament_panel') === 'root-desk' && is_string($route->getDefault('_sylament_page'))));
    $findings = ($this->check)($this::routeAccessRule('^' . preg_quote($names[0], '#') . '$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('panel "root-desk"', 'GET root-desk.localhost/ ', 'ROLE_SUPER', 'POST root-desk.localhost/_live/');
});

it("reports a page's own rule that answers GET only, since its live requests are POSTs", function (): void {
    $findings = ($this->check)($this::accessRule('ROLE_USER', new PathRequestMatcher('^/gated-desk/vault-page'), new MethodRequestMatcher(['GET'])));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('GET /gated-desk/vault-page asks for ROLE_USER', 'POST /gated-desk/vault-page/_live/', 'ROLE_SUPER');
});

it('judges the home URL of a panel whose home is a redirect, under which its search and its user menu post', function (): void {
    $panels = $this::getContainer()->get(PanelRegistry::class);
    $redirecting = array_find(array_keys($panels->all()), fn(string $id): bool => $panels->get($id)?->getRootPage() === null && $this::getContainer()->get('router')->getRouteCollection()->get("sylament.{$id}.home")?->getHost() === '');
    $path = $this::getContainer()->get('router')->getRouteCollection()->get("sylament.{$redirecting}.home")->getPath();
    $findings = ($this->check)($this::pathAccessRule('^' . preg_quote($path, '#') . '$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain("panel \"{$redirecting}\"", "GET {$path} asks for ROLE_SUPER", "POST {$path}/_live/");
});

it('leaves a home that is a redirect alone where its live requests are guarded', function (string $attribute): void {
    $routes = $this::getContainer()->get('router')->getRouteCollection();
    $panels = $this::getContainer()->get(PanelRegistry::class);
    $redirecting = array_find(array_keys($panels->all()), static fn(string $id): bool => $panels->get($id)?->getRootPage() === null && $routes->get("sylament.{$id}.home")?->getHost() === '');
    $path = preg_quote($routes->get("sylament.{$redirecting}.home")->getPath(), '#');

    expect(($this->check)($this::pathAccessRule("^{$path}$", $attribute), $this::pathAccessRule("^{$path}/", 'ROLE_SUPER')))->toBe([]);
})->with(['PUBLIC_ACCESS', 'ROLE_USER']);

it('repairs a rule by widening it to what is below the page only where nothing guards that', function (string $page, string $attribute, string $fix): void {
    $findings = ($this->check)($this::pathAccessRule("^{$page}$", $attribute));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->fix)->toContain($fix);
})->with([
    'a page opened in a guarded panel' => ['/gated-desk/gardens', 'PUBLIC_ACCESS', '^/gated-desk/gardens(?:/_live/|$)'],
    'a page of a weaker role in a guarded panel' => ['/gated-desk/gardens', 'ROLE_USER', '^/gated-desk/gardens(?:/_live/|$)'],
    'the home of a panel nothing else guards' => ['/plain-desk', 'ROLE_USER', 'as a prefix of the page\'s path, ^/plain-desk with no $'],
]);

it('judges the pages of every locale the import lists', function (): void {
    [$panels, $router] = $this->routedPanel(
        static fn(Panel $panel): Panel => $panel->id('tongue-desk')->path('tongue-desk')->pages([DeskHomePage::class]),
        static fn(RouteCollection $routes) => $routes->addPrefix('/{_locale}', requirements: ['_locale' => 'en|sk']),
    );
    $findings = $this::securityFindings(new LiveRuleParityCheck(), $panels, rules: [$this::pathAccessRule('^/en/', 'ROLE_ADMIN'), $this::pathAccessRule('^/sk/tongue-desk$', 'ROLE_ADMIN')], router: $router);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('GET /sk/tongue-desk asks for ROLE_ADMIN, POST /sk/tongue-desk/_live/');
});

it("fills a record page's placeholder to judge it", function (): void {
    $findings = ($this->check)($this::pathAccessRule('^/gated-desk/gardens/[^/]+/edit$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('GET /gated-desk/gardens/1/edit')
        ->and($findings[0]->fix)->toContain('End its path pattern with (?:/_live/|$)')->not->toContain('[^/]+');
});

describe('a page or its live requests under another firewall', function (): void {
    beforeEach(function (): void {
        // The fixture kernel's firewalls, behind one that answers its pattern first with security off or on, as the `dev`
        // firewall of SecurityBundle's recipe answers `^/assets/`.
        $this->behind = fn(string $pattern, bool $isSecurityEnabled, ?string $context = null): array => $this::securityFindings(new LiveRuleParityCheck(), security: $this::securityBehindFirewall('dev', $pattern, $isSecurityEnabled, $context));
    });

    it('reports a page that lies whole under a firewall with security: false, naming the firewall', function (): void {
        $findings = ($this->behind)('^/gated-desk/gardens/[^/]+/edit', isSecurityEnabled: false);

        expect($findings)->toHaveCount(1)
            ->and($findings[0]->severity)->toBe(Severity::Error)
            ->and($findings[0]->message)->toContain('panel "gated-desk"', 'the firewall "dev" (security: false) answers GET /gated-desk/gardens/1/edit', 'no access_control rule')
            ->and($findings[0]->fix)->toContain('firewall "dev"', '$slug')->not->toContain('prefix');
    });

    it('names the other firewall as the cause where only the live requests fall under it, and not the shape of the rule', function (bool $isSecurityEnabled, string $firewall): void {
        $findings = ($this->behind)('^/gated-desk/ledger-page/', $isSecurityEnabled);

        expect($findings)->toHaveCount(1)
            ->and($findings[0]->severity)->toBe(Severity::Error)
            ->and($findings[0]->message)->toContain('panel "gated-desk"', 'GET /gated-desk/ledger-page falls under the firewall "main"', 'POST /gated-desk/ledger-page/_live/component/get under ' . $firewall)
            ->and($findings[0]->fix)->toContain('firewall "dev"')->not->toContain('prefix');
    })->with([
        'with security: false' => [false, 'the firewall "dev" (security: false)'],
        'with security on' => [true, 'the firewall "dev"'],
    ]);

    it("leaves a panel that lies whole under it to the check of the panel's access rules", function (): void {
        expect(($this->behind)('^/gated-desk(?:/|$)', isSecurityEnabled: false))->toBe([]);
    });

    it('leaves a locale that lies whole under it to that check too, though another locale is secured', function (): void {
        $this::bootKernel(['environment' => 'localized_panel_routes']);

        expect(($this->behind)('^/fr/', isSecurityEnabled: false))->toBe([]);
    });

    it('finds nothing where the two firewalls share a session and the same rule covers both', function (): void {
        expect(($this->behind)('^/gated-desk/ledger-page/', true, 'main'))->toBe([]);
    });

    it('asks for the firewall that is off to be narrowed where the page is the side it answers', function (): void {
        // The home of the plain desk alone falls under the firewall, so the panel has no secured home to compare with.
        $findings = array_values(array_filter(($this->behind)('^/plain-desk$', isSecurityEnabled: false), static fn(Finding $finding): bool => str_contains($finding->message, 'GET /plain-desk ')));

        expect($findings)->toHaveCount(1)
            ->and($findings[0]->fix)->toContain('narrow the pattern of the firewall "dev"')->not->toContain('"main"');
    });

    it('keeps the error on a panel open to guests for a page whose own rule is lost there', function (): void {
        $security = $this::securityBehindFirewall('dev', '^/nested/.+', false);
        $severities = array_map(static fn(Finding $finding): string => $finding->severity->name, $this::securityFindings(new LiveRuleParityCheck(), rules: [$this::pathAccessRule('^/nested/', 'ROLE_ADMIN')], security: $security));

        expect(array_values(array_unique($severities)))->toBe([Severity::Error->name]);
    });

    it('warns alone where the panel is open to guests, whose pages lose no rule there', function (): void {
        $findings = ($this->behind)('^/nested/.+', isSecurityEnabled: false);

        expect($findings)->not->toBe([])
            ->and(array_unique(array_map(static fn(Finding $finding): string => $finding->severity->name, $findings)))->toBe([Severity::Warning->name]);
    });
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect($this::securityFindings(new LiveRuleParityCheck(), withSecurity: false, rules: [$this::pathAccessRule('^/gated-desk/ledger-page$', 'ROLE_SUPER')]))->toBe([]);
});

<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LoginGuestAccessCheck;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\DomainDeskPanelProvider;
use Symfony\Component\HttpFoundation\RequestMatcher\HostRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\IpsRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(string $panelId, AccessMapInterface ...$rules): array => array_values(array_filter(
        $this::securityFindings(new LoginGuestAccessCheck(), rules: array_values($rules)),
        static fn(Finding $finding): bool => str_contains($finding->message, sprintf('panel "%s"', $panelId)),
    ));
});

it("reports no error in the fixture's own sign-in desk, whose login page a PUBLIC_ACCESS rule opens", function (): void {
    expect(array_filter(($this->check)('signin-desk'), static fn(Finding $finding): bool => $finding->severity === Severity::Error))->toBe([]);
});

it('finds nothing in a login panel no rule covers', function (): void {
    expect(($this->check)('plain-desk'))->toBe([]);
});

it('reports a login URL that a rule keeps from a guest, naming the rule it falls under and the rule to add', function (): void {
    $findings = ($this->check)('plain-desk', $this::pathAccessRule('^/plain-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('panel "plain-desk"', '/plain-desk/login', 'ROLE_ADMIN', 'redirect')
        ->and($findings[0]->fix)->toContain('^/plain-desk/login(?:/|$)', 'PUBLIC_ACCESS');
});

it('judges the login slug the panel sets', function (): void {
    $findings = ($this->check)('slug-desk', $this::pathAccessRule('^/slug-desk', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('/slug-desk/sign-in', 'ROLE_SUPER');
});

it('judges the login URL the routes are imported with, under a prefix', function (): void {
    $this::bootKernel(['environment' => 'prefixed_panel_routes']);

    $findings = ($this->check)('signin-desk', $this::pathAccessRule('^/en/signin-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('/en/signin-desk/login', 'ROLE_ADMIN')
        ->and($findings[0]->message)->not->toContain('"/signin-desk/login');
});

it('judges the login URL of each locale a localized import gives it', function (): void {
    $this::bootKernel(['environment' => 'localized_panel_routes']);

    $findings = ($this->check)('plain-desk', $this::pathAccessRule('^/(?:en|fr)/plain-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->message . $findings[1]->message)->toContain('/en/plain-desk/login', '/fr/plain-desk/login');
});

it('judges the login URL on the domain the panel is served on, so a rule on that host holds for it', function (): void {
    $panels = new PanelRegistry([new DomainDeskPanelProvider()]);
    $router = new Router(new ClosureLoader(), fn(): RouteCollection => $this->loadPanelRoutes($panels, $this::getContainer()->get(ResourceRegistry::class)));

    $findings = $this::securityFindings(new LoginGuestAccessCheck(), $panels, rules: [$this::accessRule('ROLE_ADMIN', new HostRequestMatcher('^desk\\.example\\.test$'))], router: $router);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('panel "domain-desk"', '/domain-desk/login', 'ROLE_ADMIN');
});

it('warns of a PUBLIC_ACCESS rule that would open a route beside the login page too, and names the anchored rule', function (): void {
    $findings = ($this->check)('signin-desk');

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('panel "signin-desk"', '/signin-desk/login', 'would open /signin-desk/logins', 'ROLE_ADMIN')
        ->and($findings[0]->fix)->toContain('^/signin-desk/login(?:/|$)');
});

it('stays silent on a PUBLIC_ACCESS rule anchored to the login page and what is under it', function (): void {
    expect(($this->check)('plain-desk', $this::pathAccessRule('^/plain-desk/login(?:/|$)', 'PUBLIC_ACCESS'), $this::pathAccessRule('^/plain-desk', 'ROLE_USER')))->toBe([]);
});

it('stays silent on a panel a rule opens whole, whose login page no rule singles out', function (): void {
    expect(($this->check)('plain-desk', $this::pathAccessRule('^/plain-desk', 'PUBLIC_ACCESS')))->toBe([]);
});

it("probes as a client no ips rule names, so a localhost rule does not hide a remote guest's loop", function (): void {
    $findings = ($this->check)(
        'plain-desk',
        $this::accessRule('PUBLIC_ACCESS', new PathRequestMatcher('^/plain-desk'), new IpsRequestMatcher(['127.0.0.1', '::1'])),
        $this::pathAccessRule('^/plain-desk', 'ROLE_ADMIN'),
    );

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error);
});

it('stays silent on a rule an allow_if expression decides, which a check cannot evaluate', function (): void {
    $expression = new class implements Stringable {
        public function __toString(): string
        {
            return 'is_granted("ROLE_ADMIN")';
        }
    };

    expect(($this->check)('plain-desk', $this::accessRule($expression, new PathRequestMatcher('^/plain-desk/login'))))->toBe([]);
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect($this::securityFindings(new LoginGuestAccessCheck(), withSecurity: false, rules: [$this::pathAccessRule('^/plain-desk', 'ROLE_ADMIN')]))->toBe([]);
});

it("reports nothing in the account desk, whose rule opens its guest pages and nothing beside them", function (): void {
    expect(($this->check)('account-desk'))->toBe([]);
});

it('reports a register or reset page a guest cannot open, naming the rule to add', function (string $path, string $page, string $rule): void {
    $findings = ($this->check)('account-desk', $this::pathAccessRule('^' . $path . '$', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain($page, 'panel "account-desk"', $path, 'ROLE_ADMIN')
        ->and($findings[0]->fix)->toContain($rule, 'PUBLIC_ACCESS');
})->with([
    'registration' => ['/account-desk/register', 'registration page', '^/account-desk/register(?:/|$)'],
    'the request of a reset link' => ['/account-desk/password-reset/request', 'password reset request page', '^/account-desk/password-reset(?:/|$)'],
    'the reset' => ['/account-desk/password-reset/reset', 'password reset page', '^/account-desk/password-reset(?:/|$)'],
]);

it('warns of a PUBLIC_ACCESS rule that would open a route beside the register page, or beside the two reset pages', function (string $pattern, string $sibling): void {
    $findings = ($this->check)('account-desk', $this::pathAccessRule($pattern, 'PUBLIC_ACCESS'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('would open ' . $sibling, 'ROLE_USER');
})->with([
    'registration' => ['^/account-desk/register', '/account-desk/registers'],
    'password reset' => ['^/account-desk/password-reset', '/account-desk/password-resets'],
]);

it('names each reset page in its own rule on a panel that mounts them without a prefix', function (): void {
    $panels = $this::panelRegistryOf(Panel::make()->id('own')->path('account-desk/own')->passwordReset()->passwordResetRoutePrefix('/'));
    $router = new Router(new ClosureLoader(), fn(): RouteCollection => $this->loadPanelRoutes($panels, $this::getContainer()->get(ResourceRegistry::class)));

    $findings = $this::securityFindings(new LoginGuestAccessCheck(), $panels, router: $router);

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->fix)->toContain('^/account-desk/own/request(?:/|$)')
        ->and($findings[1]->fix)->toContain('^/account-desk/own/reset(?:/|$)');
});

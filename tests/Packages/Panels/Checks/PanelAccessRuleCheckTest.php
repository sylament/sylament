<?php

declare(strict_types=1);

use Sylament\Panels\Checks\PanelAccessRuleCheck;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\DomainDeskPanelProvider;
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
        ->and($findings[0]->fix)->toContain('firewall', '^/plain-desk');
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

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect(($this->check)('plain-desk', false))->toBe([]);
});

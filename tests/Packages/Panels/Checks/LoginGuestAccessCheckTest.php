<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LoginGuestAccessCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\SecurityCheckContext;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(Panel $panel, AccessMapInterface ...$rules): array => SecurityCheckContext::findings(new LoginGuestAccessCheck(), $this::getContainer(), $this::panelRegistryOf($panel), rules: array_values($rules));
});

it("reports no error in the fixture's own sign-in desk, whose login page a PUBLIC_ACCESS rule opens", function (): void {
    expect(array_filter(($this->check)(Panel::make()->id('signin-desk')->path('signin-desk')->login()), static fn(Finding $finding): bool => $finding->severity === Severity::Error))->toBe([]);
});

it('finds nothing in a panel without login(), or in a login panel no rule covers', function (): void {
    expect(($this->check)(Panel::make()->id('plain')->path('gated-desk')))->toBe([])
        ->and(($this->check)(Panel::make()->id('unruled')->path('unruled-desk')->login()))->toBe([]);
});

it('reports a login URL that a rule keeps from a guest, naming the rule it falls under and the rule to add', function (): void {
    $findings = ($this->check)(Panel::make()->id('locked')->path('gated-desk')->login());

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('panel "locked"', '/gated-desk/login', 'ROLE_ADMIN', 'redirect')
        ->and($findings[0]->fix)->toContain('^/gated-desk/login(?:/|$)', 'PUBLIC_ACCESS');
});

it('judges the login slug the panel sets', function (): void {
    $findings = ($this->check)(Panel::make()->id('locked')->path('gated-desk')->login()->loginRouteSlug('vault/enter'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('/gated-desk/vault/enter', 'ROLE_SUPER');
});

it('warns of a PUBLIC_ACCESS rule that opens a route beside the login page too, and names the anchored rule', function (): void {
    $findings = ($this->check)(Panel::make()->id('signin-desk')->path('signin-desk')->login());

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('panel "signin-desk"', '/signin-desk/login', '/signin-desk/logins', 'ROLE_ADMIN')
        ->and($findings[0]->fix)->toContain('^/signin-desk/login(?:/|$)');
});

it('stays silent on a PUBLIC_ACCESS rule anchored to the login page and what is under it', function (): void {
    expect(($this->check)(Panel::make()->id('anchored')->path('gated-desk')->login(), SecurityCheckContext::pathRule('^/gated-desk/login(?:/|$)', 'PUBLIC_ACCESS')))->toBe([]);
});

it('stays silent on a panel a rule opens whole, whose login page no rule singles out', function (): void {
    expect(($this->check)(Panel::make()->id('public')->path('gated-desk')->login(), SecurityCheckContext::pathRule('^/gated-desk', 'PUBLIC_ACCESS')))->toBe([]);
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect(SecurityCheckContext::findings(new LoginGuestAccessCheck(), $this::getContainer(), $this::panelRegistryOf(Panel::make()->id('locked')->path('gated-desk')->login()), withSecurity: false))->toBe([]);
});

<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LoginGuestAccessCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\SecurityCheckContext;

beforeEach(function (): void {
    $this->check = fn(Panel ...$panels): array => SecurityCheckContext::findings(new LoginGuestAccessCheck(), $this::getContainer(), $this::panelRegistryOf(...$panels));
});

it("finds nothing in the fixture's own sign-in desk, whose login page a PUBLIC_ACCESS rule opens", function (): void {
    expect(($this->check)(Panel::make()->id('signin-desk')->path('signin-desk')->login()))->toBe([]);
});

it('finds nothing in a panel without login(), or in a login panel no rule covers', function (): void {
    expect(($this->check)(Panel::make()->id('plain')->path('gated-desk'), Panel::make()->id('unruled')->path('unruled-desk')->login()))->toBe([]);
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

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect(SecurityCheckContext::findings(new LoginGuestAccessCheck(), $this::getContainer(), $this::panelRegistryOf(Panel::make()->id('locked')->path('gated-desk')->login()), withSecurity: false))->toBe([]);
});

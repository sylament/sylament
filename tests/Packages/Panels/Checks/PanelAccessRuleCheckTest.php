<?php

declare(strict_types=1);

use Sylament\Panels\Checks\PanelAccessRuleCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\SecurityCheckContext;

beforeEach(function (): void {
    $this->check = fn(Panel $panel, bool $withSecurity = true): array => SecurityCheckContext::findings(new PanelAccessRuleCheck(), $this::getContainer(), $this::panelRegistryOf($panel), $withSecurity);
});

it("finds nothing in the fixture's sign-in desk and gated desk, whose home pages a rule covers", function (): void {
    expect(($this->check)(Panel::make()->id('signin-desk')->path('signin-desk')->login()))->toBe([])
        ->and(($this->check)(Panel::make()->id('gated-desk')->path('gated-desk')->login()))->toBe([]);
});

it('finds nothing in a panel without login(), however open its home page is', function (): void {
    expect(($this->check)(Panel::make()->id('open')->path('unruled-desk')))->toBe([]);
});

it('warns of a login() panel whose home URL no access_control rule covers, and says when that is right', function (): void {
    $findings = ($this->check)(Panel::make()->id('unruled')->path('unruled-desk')->login());

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('Panel "unruled"', '/unruled-desk', 'no access_control rule')
        ->and($findings[0]->fix)->toContain('^/unruled-desk', 'IsGranted');
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect(($this->check)(Panel::make()->id('unruled')->path('unruled-desk')->login(), withSecurity: false))->toBe([]);
});

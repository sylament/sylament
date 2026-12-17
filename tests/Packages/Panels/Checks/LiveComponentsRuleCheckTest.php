<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LiveComponentsRuleCheck;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\Severity;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(AccessMapInterface ...$rules): array => $this::securityFindings(new LiveComponentsRuleCheck(), rules: array_values($rules));
});

it("stays silent on the fixture kernel's rules, none of which covers /_components", function (): void {
    expect(($this->check)())->toBe([]);
});

it('stays silent on a rule that covers the whole site, /_components among the rest', function (): void {
    expect(($this->check)($this::pathAccessRule('^/', 'ROLE_USER')))->toBe([]);
});

it("notes a rule on /_components, which now covers only the application's own live components", function (): void {
    $findings = ($this->check)($this::pathAccessRule('^/_components', 'ROLE_USER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Note)
        ->and($findings[0]->message)->toContain('/_components/', 'ROLE_USER', "application's own live components")
        ->and($findings[0]->fix)->toContain('SylamentPanelsBundle::LIVE_ROUTE');
});

it('stays silent in an application with no panel', function (): void {
    expect($this::securityFindings(new LiveComponentsRuleCheck(), new PanelRegistry([]), rules: [$this::pathAccessRule('^/_components', 'ROLE_USER')]))->toBe([]);
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect($this::securityFindings(new LiveComponentsRuleCheck(), withSecurity: false, rules: [$this::pathAccessRule('^/_components', 'ROLE_USER')]))->toBe([]);
});

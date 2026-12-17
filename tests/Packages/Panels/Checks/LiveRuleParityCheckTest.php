<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LiveRuleParityCheck;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\SecurityCheckContext;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(AccessMapInterface ...$rules): array => SecurityCheckContext::findings(new LiveRuleParityCheck(), $this::getContainer(), rules: array_values($rules));
});

it("stays silent on the fixture kernel's prefix rules, which hold for a page's live requests as for its page", function (): void {
    expect(($this->check)())->toBe([]);
});

it('reports a page rule anchored with $, which the live URL under the page never matches', function (): void {
    $findings = ($this->check)(SecurityCheckContext::pathRule('^/gated-desk/ledger-page$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('panel "gated-desk"', 'GET /gated-desk/ledger-page', 'ROLE_SUPER', 'POST /gated-desk/ledger-page/_live/', 'ROLE_ADMIN')
        ->and($findings[0]->fix)->toContain('^/gated-desk/ledger-page', 'prefix');
});

it("reports a rule keyed on a page's route, which its live requests carry the live route's name instead of", function (): void {
    $findings = ($this->check)(SecurityCheckContext::routeRule('^sylament\.gated-desk\.pages\.tally-page$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('GET /gated-desk/tally-page', 'ROLE_SUPER', 'ROLE_ADMIN');
});

it('reports a rule that answers GET only', function (): void {
    $findings = ($this->check)(SecurityCheckContext::pathRule('^/gated-desk/vault-page', 'ROLE_SUPER'), SecurityCheckContext::methodRule('GET', 'ROLE_USER'));

    expect($findings)->not->toBe([])
        ->and($findings[0]->message)->toContain('ROLE_USER');
});

it("fills a record page's placeholder to judge it", function (): void {
    $findings = ($this->check)(SecurityCheckContext::pathRule('^/gated-desk/gardens/[^/]+/edit$', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('GET /gated-desk/gardens/1/edit');
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect(SecurityCheckContext::findings(new LiveRuleParityCheck(), $this::getContainer(), withSecurity: false, rules: [SecurityCheckContext::pathRule('^/gated-desk/ledger-page$', 'ROLE_SUPER')]))->toBe([]);
});

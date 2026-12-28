<?php

declare(strict_types=1);

use Sylament\Panels\Checks\TrustedHostsCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $project = WorkerDirectory::path() . '/storage/check-trusted-hosts';
    $this->writeCheckProject($project);
    $this->check = fn(Panel $panel, array|string $trustedHosts = []): array => $this::panelFindings(new TrustedHostsCheck(), $project, panelRegistry: $this::panelRegistryOf($panel), trustedHosts: $trustedHosts);
});

it('reports a panel that emails links on any host', function (Closure $panel): void {
    $findings = ($this->check)($panel());

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "mail"', 'Host')
        ->and($findings[0]->fix)->toContain('framework.trusted_hosts', 'domain()');
})->with([
    'a password reset' => [fn(): Panel => Panel::make()->id('mail')->passwordReset()],
    'email verification' => [fn(): Panel => Panel::make()->id('mail')->emailVerification()],
    'email change verification' => [fn(): Panel => Panel::make()->id('mail')->emailChangeVerification()],
]);

it('stays silent on a panel with a domain, and once the application names its hosts', function (): void {
    expect(($this->check)(Panel::make()->id('mail')->passwordReset()->domain('example.test')))->toBe([])
        ->and(($this->check)(Panel::make()->id('mail')->passwordReset(), ['^example\.test$']))->toBe([]);
});

it('reports nothing for a panel that emails no link', function (): void {
    expect(($this->check)(Panel::make()->id('open')->login()->registration()->profile()))->toBe([]);
});

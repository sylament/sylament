<?php

declare(strict_types=1);

use Sylament\Panels\Checks\AccountLimiterLockCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $project = WorkerDirectory::path() . '/storage/check-limiter-lock';
    $this->writeCheckProject($project);
    $this->check = fn(Panel $panel, bool $hasLockFactory = false, array $packages = []): array => $this::panelFindings(new AccountLimiterLockCheck(), $project, $packages, $this::panelRegistryOf($panel), hasLockFactory: $hasLockFactory);
});

it('warns that parallel requests pass the limits without a lock', function (Closure $panel): void {
    $findings = ($this->check)($panel());

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('Panel "limited"', 'together')
        ->and($findings[0]->fix)->toContain('composer require symfony/lock');
})->with([
    'registration' => [fn(): Panel => Panel::make()->id('limited')->registration()],
    'a password reset' => [fn(): Panel => Panel::make()->id('limited')->passwordReset()],
    'email verification' => [fn(): Panel => Panel::make()->id('limited')->emailVerification()],
    'email change verification' => [fn(): Panel => Panel::make()->id('limited')->emailChangeVerification()],
    'a profile' => [fn(): Panel => Panel::make()->id('limited')->profile()],
]);

it('asks to configure a lock that is installed and not wired', function (): void {
    $findings = ($this->check)(Panel::make()->id('limited')->profile(), packages: ['symfony/lock']);

    expect($findings[0]->fix)->toContain('lock.factory')->not->toContain('composer require');
});

it('stays silent once the application has a lock factory', function (): void {
    expect(($this->check)(Panel::make()->id('limited')->registration(), true))->toBe([]);
});

it('reports nothing for a panel that uses none of the account pages', function (): void {
    expect(($this->check)(Panel::make()->id('open')->login()))->toBe([]);
});

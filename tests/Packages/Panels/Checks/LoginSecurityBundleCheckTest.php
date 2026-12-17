<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LoginSecurityBundleCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bundle\SecurityBundle\SecurityBundle;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-login-bundle';
    $this->writeCheckProject($this->project);
    $this->check = fn(Panel $panel, array $packages = ['symfony/security-bundle'], array $bundles = ['SecurityBundle' => SecurityBundle::class]): array => $this::panelFindings(new LoginSecurityBundleCheck(), $this->project, $packages, $this::panelRegistryOf($panel), bundles: $bundles);
});

it('finds nothing in a login() panel of a kernel that registers SecurityBundle', function (): void {
    expect(($this->check)(Panel::make()->id('desk')->login()))->toBe([]);
});

it('finds nothing in a panel without login(), whether or not the kernel registers SecurityBundle', function (): void {
    expect(($this->check)(Panel::make()->id('open'), [], []))->toBe([]);
});

it('reports a login() panel of a kernel without SecurityBundle as an error that asks to register an installed bundle', function (): void {
    $findings = ($this->check)(Panel::make()->id('desk')->login(), bundles: []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "desk" calls login()', 'SecurityBundle')
        ->and($findings[0]->fix)->toContain('Register Symfony\Bundle\SecurityBundle\SecurityBundle in config/bundles.php')
        ->not->toContain('composer require');
});

it('names the package to install when SecurityBundle is not installed either', function (): void {
    $findings = ($this->check)(Panel::make()->id('desk')->login(), [], []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->fix)->toContain('composer require symfony/security-bundle');
});

it('reports each login() panel of a kernel without SecurityBundle', function (): void {
    $findings = $this::panelFindings(new LoginSecurityBundleCheck(), $this->project, [], $this::panelRegistryOf(Panel::make()->id('one')->login(), Panel::make()->id('plain'), Panel::make()->id('two')->login()));

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->message)->toContain('"one"')
        ->and($findings[1]->message)->toContain('"two"');
});

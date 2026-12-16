<?php

declare(strict_types=1);

use Sylament\Support\Checks\MakerBundleCheck;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bundle\MakerBundle\MakerBundle;

beforeEach(function (): void {
    $this->check = fn(array $packages, array $bundles, string $environment = 'dev', bool $isDebug = true): array => $this::findings(new MakerBundleCheck(), WorkerDirectory::path() . '/storage/check-maker', $packages, bundles: $bundles, isDebug: $isDebug, environment: $environment);
});

it('notes that MakerBundle is not installed, in the dev environment only, as advice and never as an error', function (): void {
    $findings = ($this->check)([], []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Note)
        ->and($findings[0]->message)->toContain('symfony/maker-bundle is not installed')
        ->and($findings[0]->fix)->toContain('composer require --dev symfony/maker-bundle')
        ->and(($this->check)([], [], environment: 'test'))->toBe([])
        ->and(($this->check)([], [], environment: 'prod', isDebug: false))->toBe([]);
});

it('notes that MakerBundle is installed but the kernel does not register it', function (): void {
    $findings = ($this->check)(['symfony/maker-bundle'], []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('installed, but the kernel does not register')
        ->and($findings[0]->fix)->toContain('config/bundles.php', MakerBundle::class . "::class => ['dev' => true]")->not->toContain('composer require');
});

it('finds nothing when the kernel registers MakerBundle', function (): void {
    expect(($this->check)(['symfony/maker-bundle'], ['MakerBundle' => MakerBundle::class]))->toBe([]);
});

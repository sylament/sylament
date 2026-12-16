<?php

declare(strict_types=1);

use Sylament\Support\Commands\InstalledPackageReader;

it("reads every installed package's type, requirements, keywords, autoload and dev flag from the installed.json beside Composer's runtime", function (): void {
    $packages = new InstalledPackageReader()->getPackages();

    expect($packages['sylament/panels']->type)->toBe('symfony-bundle')
        ->and($packages['sylament/panels']->keywords)->toContain('symfony-ux')
        ->and($packages['sylament/panels']->requires)->toContain('sylament/support')
        ->and($packages['sylament/panels']->psr4)->toBe(['Sylament\\Panels\\' => ['src/']])
        ->and($packages['sylament/panels']->installPath)->toBe(dirname(__DIR__, 4) . '/packages/panels')
        ->and($packages['sylament/panels']->isDev)->toBeFalse()
        ->and($packages['symfony/maker-bundle']->isDev)->toBeTrue();
});

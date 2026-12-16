<?php

declare(strict_types=1);

use Sylament\Panels\Checks\ThemeAssetCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Assets\Theme;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-theme';
    $this->writeCheckProject($this->project);
    $this->check = fn(Panel $panel): array => $this::panelFindings(new ThemeAssetCheck(), $this->project, panelRegistry: $this::panelRegistryOf($panel));
});

it("finds nothing for a theme an asset path holds, a remote theme, or a panel that names none and keeps Sylament's sheet", function (): void {
    $this->dumpProjectFiles($this->project, ['assets/styles/admin-theme.css' => ":root {}\n"]);

    expect(($this->check)(Panel::make()->id('admin')->theme('styles/admin-theme.css')))->toBe([])
        ->and(($this->check)(Panel::make()->id('remote')->theme('https://cdn.example.com/admin-theme.css')))->toBe([])
        ->and(($this->check)(Panel::make()->id('plain')))->toBe([]);
});

it('reports a theme no asset path holds, such as one not compiled yet, naming the panel, the path and the repair', function (): void {
    $findings = ($this->check)(Panel::make()->id('admin')->theme('styles/admin-theme.css'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "admin"', 'styles/admin-theme.css', 'no asset path holds')
        ->and($findings[0]->fix)->toContain('make:sylament-theme', 'debug:asset-map');
});

it('reports a theme with no path, naming the path to give it', function (): void {
    $findings = ($this->check)(Panel::make()->id('admin')->theme(Theme::make('admin')));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "admin"', 'has no path')
        ->and($findings[0]->fix)->toContain("->theme('styles/admin-theme.css')");
});

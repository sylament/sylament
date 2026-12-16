<?php

declare(strict_types=1);

use Sylament\Panels\Checks\StylesheetAssetCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Assets\Css;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-stylesheets';
    $this->writeCheckProject($this->project);
    $this->check = fn(Panel $panel): array => $this::panelFindings(new StylesheetAssetCheck(), $this->project, panelRegistry: $this::panelRegistryOf($panel));
});

it('finds nothing for a stylesheet an asset path holds, a remote one, or a panel that registers none', function (): void {
    $this->dumpProjectFiles($this->project, ['assets/styles/blog.css' => "body {}\n"]);

    expect(($this->check)(Panel::make()->id('admin')->assets([Css::make('blog', 'styles/blog.css'), Css::make('cdn', 'https://cdn.example.com/blog.css'), Css::make('cdn-relative', '//cdn.example.com/blog.css')])))->toBe([])
        ->and(($this->check)(Panel::make()->id('plain')))->toBe([]);
});

it('reports a stylesheet no asset path holds, naming the panel, the package, the id and the path', function (): void {
    $findings = ($this->check)(Panel::make()->id('admin')->assets([Css::make('blog', 'styles/blog.css')], 'acme/blog'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "admin"', '"blog"', '"acme/blog"', 'styles/blog.css', 'no asset path holds')
        ->and($findings[0]->fix)->toContain('debug:asset-map');
});

it('reports a stylesheet with no path', function (): void {
    $findings = ($this->check)(Panel::make()->id('admin')->assets([Css::make('blog')]));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "admin"', '"blog"', 'has no path');
});

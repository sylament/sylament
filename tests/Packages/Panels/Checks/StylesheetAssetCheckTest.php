<?php

declare(strict_types=1);

use Sylament\Panels\Checks\StylesheetAssetCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Assets\Css;
use Sylament\Support\Checks\Severity;
use Sylament\Support\Twig\Extension\ColorExtension;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Asset\Packages;
use Symfony\Component\AssetMapper\AssetMapperInterface;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-stylesheets';
    $this->writeCheckProject($this->project);
    $this->check = fn(Panel $panel, array $appWide = []): array => $this::panelFindings(new StylesheetAssetCheck(new ColorExtension(static::getContainer()->get('sylament_support.color_manager'), new Packages(), static::getContainer()->get(AssetMapperInterface::class), $appWide)), $this->project, panelRegistry: $this::panelRegistryOf($panel));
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

it('reports an app-wide sylament.stylesheets sheet no asset path holds, naming the id and the package, and skips a remote one', function (): void {
    $this->dumpProjectFiles($this->project, ['assets/styles/ok.css' => "body {}\n"]);

    $findings = ($this->check)(Panel::make()->id('admin'), ['acme/blog' => ['blog' => 'styles/blog.css', 'ok' => 'styles/ok.css', 'cdn' => 'https://cdn.example.com/blog.css']]);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Stylesheet "blog" of package "acme/blog"', 'styles/blog.css', 'no asset path holds')
        ->and($findings[0]->fix)->toContain('debug:asset-map');
});

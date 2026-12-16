<?php

declare(strict_types=1);

use Sylament\Support\Checks\AppWideStylesheetAssetCheck;
use Sylament\Support\Checks\Severity;
use Sylament\Support\Twig\Extension\ColorExtension;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Asset\Packages;
use Symfony\Component\AssetMapper\AssetMapperInterface;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-app-wide-stylesheets';
    $this->writeCheckProject($this->project);
    $this->check = fn(array $appWide): array => $this::findings(new AppWideStylesheetAssetCheck(new ColorExtension(static::getContainer()->get('sylament_support.color_manager'), new Packages(), static::getContainer()->get(AssetMapperInterface::class), $appWide)), $this->project);
});

it('reports an app-wide sylament.stylesheets sheet no asset path holds, naming the id and the package, and skips a remote one', function (): void {
    $this->dumpProjectFiles($this->project, ['assets/styles/ok.css' => "body {}\n"]);

    $findings = ($this->check)(['acme/blog' => ['blog' => 'styles/blog.css', 'ok' => 'styles/ok.css', 'cdn' => 'https://cdn.example.com/blog.css']]);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Stylesheet "blog" of package "acme/blog"', 'styles/blog.css', 'no asset path holds')
        ->and($findings[0]->fix)->toContain('debug:asset-map');
});

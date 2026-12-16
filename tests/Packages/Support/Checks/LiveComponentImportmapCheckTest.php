<?php

declare(strict_types=1);

use Sylament\Support\Checks\LiveComponentImportmapCheck;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-live-importmap';
    $this->writeCheckProject($this->project);
    $this->dumpProjectFiles($this->project, [
        'vendor/symfony/ux-live-component/assets/package.json' => json_encode(['symfony' => ['importmap' => ['@hotwired/stimulus' => '^3.0.0', '@symfony/ux-live-component' => 'path:%PACKAGE%/dist/live_controller.js']]], JSON_THROW_ON_ERROR),
        'vendor/symfony/ux-live-component/assets/dist/live_controller.js' => "export {};\n",
    ]);
    $this->importmap = fn(string $entry): int|false => file_put_contents("{$this->project}/importmap.php", "<?php\n\nreturn [\n    {$entry}\n];\n");
    $this->check = fn(array $packages = ['symfony/ux-live-component']): array => $this::findings(new LiveComponentImportmapCheck(), $this->project, $packages);
});

it('finds nothing when the entry resolves, in the logical form of a linked install or the path form of a mirrored one', function (string $entry): void {
    ($this->importmap)($entry);

    expect(($this->check)())->toBe([]);
})->with([
    'logical' => ["'@symfony/ux-live-component' => ['path' => '@symfony/ux-live-component/live_controller.js']"],
    'mirrored' => ["'@symfony/ux-live-component' => ['path' => './vendor/symfony/ux-live-component/assets/dist/live_controller.js']"],
]);

it('reports the entry UX LiveComponent declares as an error when importmap.php lacks it, holds it as a remote package or maps it to no asset', function (string $entry, string $named): void {
    ($this->importmap)($entry);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('@symfony/ux-live-component', $named, 'no Stimulus controller starts')
        ->and($findings[0]->fix)->toContain('sylament:install', 'composer update symfony/ux-live-component');
})->with([
    'no entry' => ["'other' => ['path' => './assets/app.js']", 'has no @symfony/ux-live-component entry'],
    'a remote entry' => ["'@symfony/ux-live-component' => ['version' => '3.9.0', 'type' => 'js']", 'remote package'],
    'a path no asset path holds' => ["'@symfony/ux-live-component' => ['path' => './vendor/symfony/ux-live-component/assets/dist/gone.js']", 'which no asset path holds'],
]);

it('finds nothing when UX LiveComponent is not installed', function (): void {
    ($this->importmap)("'other' => ['path' => './assets/app.js']");

    expect(($this->check)([]))->toBe([]);
});

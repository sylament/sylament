<?php

declare(strict_types=1);

use Sylament\Panels\Checks\PackageImportCheck;
use Sylament\Panels\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-imports';
    $this->writeCheckProject($this->project);
    $this->dumpProjectFiles($this->project, [
        'vendor/sylament/support/assets/package.json' => json_encode(['symfony' => ['importmap' => ['@sylament/support' => 'path:%PACKAGE%/dist/utils/index.js', 'sortablejs' => '^1.15.7']]], JSON_THROW_ON_ERROR),
        'vendor/sylament/support/assets/dist/utils/index.js' => "export {};\n",
        'vendor/acme/other/assets/package.json' => json_encode(['symfony' => ['importmap' => ['@acme/other' => 'path:%PACKAGE%/dist/index.js']]], JSON_THROW_ON_ERROR),
    ]);
    $this->importmap = fn (string $entry): int|false => file_put_contents("{$this->project}/importmap.php", "<?php\n\nreturn [\n    {$entry}\n];\n");
    $this->check = fn (): array => $this::findings(new PackageImportCheck(), $this->project, ['sylament/support', 'acme/other']);
});

it('finds nothing when the entry resolves, in the logical form of a linked install or the path form of a mirrored one', function (string $entry): void {
    ($this->importmap)($entry);

    expect(($this->check)())->toBe([]);
})->with([
    'logical' => ["'@sylament/support' => ['path' => '@sylament/support/utils/index.js']"],
    'mirrored' => ["'@sylament/support' => ['path' => './vendor/sylament/support/assets/dist/utils/index.js']"],
]);

it('reports a path entry a Sylament package declares as an error when importmap.php lacks it, holds it as a remote package or maps it to no asset', function (string $entry, string $named): void {
    ($this->importmap)($entry);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('@sylament/support', $named)
        ->and($findings[0]->fix)->toContain('sylament:install');
})->with([
    'no entry' => ["'other' => ['path' => './assets/app.js']", 'has no @sylament/support entry'],
    'a remote entry' => ["'@sylament/support' => ['version' => '1.0.0', 'type' => 'js']", 'remote package'],
    'a path no asset path holds' => ["'@sylament/support' => ['path' => './vendor/sylament/support/assets/dist/utils/gone.js']", 'which no asset path holds'],
]);

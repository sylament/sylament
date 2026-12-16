<?php

declare(strict_types=1);

use Sylament\Panels\Checks\ImportmapEntrypointCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-entrypoints';
    $this->writeCheckProject($this->project);
    $this->check = fn(array $entrypoints = ['sylament']): array => $this::panelFindings(new ImportmapEntrypointCheck(), $this->project, panelRegistry: $this::panelRegistryOf(Panel::make()->id('shop')->importmap($entrypoints)));
    $this->importmap = fn(string $entries): int|false => file_put_contents("{$this->project}/importmap.php", "<?php\n\nreturn [\n{$entries}\n];\n");
});

it('finds nothing when every entrypoint a panel loads is an entrypoint of importmap.php that resolves to an asset', function (): void {
    expect(($this->check)())->toBe([]);
});

it('reports an entrypoint that importmap.php lacks, naming the panel and the repair', function (string $name, string $repair): void {
    ($this->importmap)("    'app' => ['path' => './assets/app.js', 'entrypoint' => true],");

    $findings = ($this->check)([$name]);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "shop"', "\"{$name}\"", 'importmap.php lacks')
        ->and($findings[0]->fix)->toContain($repair);
})->with([
    'the sylament entrypoint' => ['sylament', 'sylament:install --panels and answer with the ID of a panel you have'],
    'another one the panel names' => ['admin', "Add 'admin'"],
]);

it('reports an entry importmap.php does not mark as an entrypoint', function (): void {
    ($this->importmap)("    'sylament' => ['path' => './assets/sylament.js'],");

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain("does not mark it 'entrypoint' => true");
});

it('reports a local entrypoint whose path no asset path holds, without compiling an asset', function (): void {
    ($this->importmap)("    'sylament' => ['path' => './assets/gone.js', 'entrypoint' => true],");

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('./assets/gone.js', 'no asset path holds');
});

it('takes a remote entrypoint as it is, since it has no file to resolve', function (): void {
    ($this->importmap)("    'sylament' => ['version' => '1.0.0', 'type' => 'js', 'entrypoint' => true],");

    expect(($this->check)())->toBe([]);
});

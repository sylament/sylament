<?php

declare(strict_types=1);

use Sylament\Panels\Checks\BundleRegistrationCheck;
use Sylament\Panels\Checks\Severity;
use Sylament\Tables\SylamentTablesBundle;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-bundles';
    $this->check = fn (array $packages, array $bundles, bool $isDebug = true): array => $this::findings(new BundleRegistrationCheck(), $this->project, $packages, bundles: $bundles, isDebug: $isDebug);
    $this->bundle = fn (string $name, string $namespace, array $declaration = []): array => [$name => [
        'type' => 'symfony-bundle',
        'psr4' => [$namespace => ['src/']],
        ...$declaration,
    ]];
    $this->writeBundle = function (string $name, string $class): void {
        $this->dumpProjectFiles($this->project, ["vendor/{$name}/src/{$class}.php" => "<?php\n"]);
    };
});

it('reports a Sylament bundle that is installed but not registered as an error naming its class and the repair', function (): void {
    ($this->writeBundle)('sylament/tables', 'SylamentTablesBundle');

    $findings = ($this->check)(($this->bundle)('sylament/tables', 'Sylament\\Tables\\'), []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('sylament/tables', SylamentTablesBundle::class)
        ->and($findings[0]->fix)->toContain(SylamentTablesBundle::class . "::class => ['all' => true]", 'config/bundles.php');
});

it('reports nothing for a bundle the kernel registers', function (): void {
    ($this->writeBundle)('sylament/tables', 'SylamentTablesBundle');

    expect(($this->check)(($this->bundle)('sylament/tables', 'Sylament\\Tables\\'), ['SylamentTablesBundle' => SylamentTablesBundle::class]))->toBe([]);
});

it('reports a plugin bundle that requires Sylament and is not registered as a warning, since leaving it out may be deliberate', function (): void {
    ($this->writeBundle)('acme/fake-plugin', 'AcmeFakePluginBundle');

    $findings = ($this->check)(($this->bundle)('acme/fake-plugin', 'Acme\\FakePlugin\\', ['requires' => ['sylament/forms']]), []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('acme/fake-plugin', 'Acme\\FakePlugin\\AcmeFakePluginBundle')
        ->and($findings[0]->fix)->toContain('on purpose');
});

it('reports a placeholder bundle, which adds nothing yet, as a note', function (): void {
    ($this->writeBundle)('sylament/infolists', 'SylamentInfolistsBundle');

    $findings = ($this->check)(($this->bundle)('sylament/infolists', 'Sylament\\Infolists\\'), []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Note)
        ->and($findings[0]->message)->toContain('sylament/infolists', 'nothing is missing today');
});

it('leaves out what is no bundle of Sylament or of a plugin of it', function (): void {
    ($this->writeBundle)('acme/other', 'AcmeOtherBundle');
    ($this->writeBundle)('sylament/tables', 'SylamentTablesBundle');

    expect(($this->check)([
        ...($this->bundle)('acme/other', 'Acme\\Other\\', ['requires' => ['symfony/console']]),
        ...($this->bundle)('sylament/tables', 'Sylament\\Tables\\', ['type' => 'library']),
        ...($this->bundle)('sylament/forms', 'Sylament\\Forms\\'),
    ], []))->toBe([]);
});

it('skips a dev package unless the kernel runs in debug, since its registration is dev-only', function (): void {
    ($this->writeBundle)('acme/dev-plugin', 'AcmeDevPluginBundle');
    $packages = ($this->bundle)('acme/dev-plugin', 'Acme\\DevPlugin\\', ['requires' => ['sylament/forms'], 'isDev' => true]);

    expect(($this->check)($packages, [], isDebug: false))->toBe([])
        ->and(($this->check)($packages, [], isDebug: true))->toHaveCount(1);
});

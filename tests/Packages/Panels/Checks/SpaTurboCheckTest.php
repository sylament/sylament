<?php

declare(strict_types=1);

use Sylament\Panels\Checks\SpaTurboCheck;
use Sylament\Panels\Panel;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\UX\Turbo\TurboBundle;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-spa';
    $this->writeCheckProject($this->project);
    $this->wire = function (bool $import = true, bool $controller = true): void {
        $this->dumpProjectFiles($this->project, [
            'importmap.php' => "<?php\n\nreturn [\n    'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true],\n" . ($import ? "    '@hotwired/turbo' => ['version' => '8.0.13'],\n" : '') . "];\n",
            'assets/controllers.json' => json_encode(['controllers' => ['@symfony/ux-turbo' => ['turbo-core' => ['enabled' => $controller, 'fetch' => 'eager']]]], JSON_THROW_ON_ERROR),
        ]);
    };
    $this->check = fn(Panel $panel, array $packages = ['symfony/ux-turbo'], array $bundles = ['TurboBundle' => TurboBundle::class]): array => $this::panelFindings(new SpaTurboCheck(), $this->project, $packages, $this::panelRegistryOf($panel), bundles: $bundles);
});

it('finds nothing in a spa() panel of an application that installs, registers and wires Turbo', function (): void {
    ($this->wire)();

    expect(($this->check)(Panel::make()->id('wired')->spa()))->toBe([]);
});

it('finds nothing in a panel without spa(), however Turbo is wired', function (): void {
    expect(($this->check)(Panel::make()->id('plain'), [], []))->toBe([])
        ->and(($this->check)(Panel::make()->id('closure')->spa(static fn(): bool => false), [], []))->toBe([]);
});

it('reports a spa() panel with nothing of Turbo as one error naming each missing piece and the package to install', function (): void {
    ($this->wire)(import: false, controller: false);
    unlink("{$this->project}/assets/controllers.json");

    $findings = ($this->check)(Panel::make()->id('bare')->spa(), [], []);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "bare" enables spa()', 'symfony/ux-turbo is not installed', 'the kernel does not register TurboBundle', 'importmap.php has no @hotwired/turbo entry', 'does not enable the turbo-core controller')
        ->and($findings[0]->fix)->toContain('composer require symfony/ux-turbo');
});

it('reports the pieces of an installed Turbo that are not wired, and the repair that registers them', function (bool $import, bool $controller, array $bundles, string $named): void {
    ($this->wire)($import, $controller);

    $findings = ($this->check)(Panel::make()->id('half')->spa(), bundles: $bundles);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain($named)
        ->not->toContain('is not installed')
        ->and($findings[0]->fix)->toContain('Register Symfony\UX\Turbo\TurboBundle');
})->with([
    'the bundle' => [true, true, [], 'the kernel does not register TurboBundle'],
    'the import map entry' => [false, true, ['TurboBundle' => TurboBundle::class], 'importmap.php has no @hotwired/turbo entry'],
    'the controller disabled' => [true, false, ['TurboBundle' => TurboBundle::class], 'does not enable the turbo-core controller'],
]);

it("turns the getter's LogicException into that panel's error and goes on to the next panel", function (): void {
    ($this->wire)();
    $withoutTurbo = new class extends Panel {
        protected function getTurboBundleClass(): string
        {
            return 'Symfony\UX\Turbo\MissingTurboBundle';
        }
    };

    $findings = $this::panelFindings(new SpaTurboCheck(), $this->project, ['symfony/ux-turbo'], $this::panelRegistryOf($withoutTurbo->id('missing')->spa(), Panel::make()->id('unwired')->spa()), bundles: []);

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('Panel "missing" calls spa()', 'symfony/ux-turbo')
        ->and($findings[0]->fix)->toContain('composer require symfony/ux-turbo')
        ->and($findings[1]->message)->toContain('Panel "unwired" enables spa()');
});

<?php

declare(strict_types=1);

use Sylament\Panels\Checks\SourceUnavailable;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-context';
    $this->writeCheckProject($this->project);
    $this->context = fn (?PanelRegistry $panels = null) => $this::checkContext($this->project, panelRegistry: $panels ?? new PanelRegistry([]));
    $this->brokenPanels = new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            throw new RuntimeException('The admin provider is broken.');
        }
    }]);
});

it('reports a source that fails once, as the first reader, and tells every later reader it was already reported', function (): void {
    $context = ($this->context)($this->brokenPanels);
    $failure = static function () use ($context): SourceUnavailable {
        try {
            $context->getPanels();
        } catch (SourceUnavailable $sourceUnavailable) {
            return $sourceUnavailable;
        }

        throw new LogicException('The panels were read.');
    };

    $first = $failure();
    $second = $failure();

    expect($first->isFirst)->toBeTrue()
        ->and($first->source)->toBe('panels')
        ->and($first->getMessage())->toBe('The panels could not be built: The admin provider is broken.')
        ->and($second->isFirst)->toBeFalse()
        ->and($second->source)->toBe('panels');
});

it('reads the panels before the routes, so a provider that throws is one failure and never also a routing one', function (): void {
    $context = ($this->context)($this->brokenPanels);

    expect(fn () => $context->getRoutes())->toThrow(SourceUnavailable::class, 'The panels could not be built');
});

it('reads controllers.json as nothing when it is missing and as no package when it is blank', function (): void {
    $context = ($this->context)();
    unlink("{$this->project}/assets/controllers.json");

    expect($context->getApplicationControllers())->toBeNull();

    file_put_contents("{$this->project}/assets/controllers.json", " \n");

    expect(($this->context)()->getApplicationControllers())->toBe([]);
});

it('fails the source of a controllers.json that is no JSON object, naming the file and the part', function (string $contents, string $cause): void {
    file_put_contents("{$this->project}/assets/controllers.json", $contents);

    expect(fn () => ($this->context)()->getApplicationControllers())->toThrow(SourceUnavailable::class, "assets/controllers.json could not be read: assets/controllers.json {$cause}");
})->with([
    'invalid JSON' => ['{"controllers": ', 'is no valid JSON'],
    'no object at all' => ['1', 'holds no object.'],
    'no object for the controllers' => ['{"controllers": 1}', 'holds no object under "controllers"'],
    'no object for a package' => ['{"controllers": {"@sylament/forms": 1}}', 'holds no object under "@sylament/forms"'],
]);

it('shows a path relative to the project directory and leaves a path outside it as it is', function (): void {
    $context = ($this->context)();

    expect($context->relativePath("{$this->project}/assets/app.js"))->toBe('assets/app.js')
        ->and($context->relativePath('/elsewhere/app.js'))->toBe('/elsewhere/app.js');
});

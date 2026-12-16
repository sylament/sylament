<?php

declare(strict_types=1);

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\SourceUnavailable;
use Sylament\Tests\Infrastructure\WorkerDirectory;

it('reads the panels before the routes, so a provider that throws is one failure and never also a routing one', function (): void {
    $project = WorkerDirectory::path() . '/storage/panel-check-context';
    $this->writeCheckProject($project);
    $context = $this::panelCheckContext($project, panelRegistry: new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            throw new RuntimeException('The admin provider is broken.');
        }
    }]));

    expect(fn() => $context->getRoutes())->toThrow(SourceUnavailable::class, 'The panels could not be built: The admin provider is broken.');
});

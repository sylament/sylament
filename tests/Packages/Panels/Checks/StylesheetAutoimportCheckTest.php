<?php

declare(strict_types=1);

use Sylament\Panels\Checks\Severity;
use Sylament\Panels\Checks\StylesheetAutoimportCheck;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-autoimport';
    $this->writeCheckProject($this->project);
    $this->controllers = fn (array $autoimport): int|false => file_put_contents("{$this->project}/assets/controllers.json", json_encode(['controllers' => ['@sylament/support' => ['core' => ['enabled' => true, 'fetch' => 'eager', 'autoimport' => $autoimport]]]], JSON_THROW_ON_ERROR));
});

it('warns once about the stale stylesheet autoimport, since sylament_styles() already links the stylesheet', function (): void {
    ($this->controllers)(['@sylament/support/styles/index.css' => true]);

    $findings = $this::findings(new StylesheetAutoimportCheck(), $this->project);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('@sylament/support/styles/index.css');
});

it('finds nothing when no controller autoimports the stylesheet or the file is absent', function (array $autoimport): void {
    ($this->controllers)($autoimport);

    expect($this::findings(new StylesheetAutoimportCheck(), $this->project))->toBe([]);

    unlink("{$this->project}/assets/controllers.json");

    expect($this::findings(new StylesheetAutoimportCheck(), $this->project))->toBe([]);
})->with([
    'another stylesheet' => [['@symfony/ux-live-component/dist/live.min.css' => true]],
    'the stylesheet switched off' => [['@sylament/support/styles/index.css' => false]],
]);

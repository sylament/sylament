<?php

declare(strict_types=1);

use Sylament\Support\Checks\Severity;
use Sylament\Support\Checks\StimulusSetupCheck;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-stimulus';
    $this->writeCheckProject($this->project);
});

it('finds nothing in a project with the bootstrap file and the stimulus-bundle entry', function (): void {
    expect($this::findings(new StimulusSetupCheck(), $this->project))->toBe([]);
});

it('reports each missing piece in one error that advises the recipe once', function (array $remove, array $named): void {
    foreach ($remove as $piece) {
        match ($piece) {
            'bootstrap' => unlink("{$this->project}/assets/stimulus_bootstrap.js"),
            'entry' => file_put_contents("{$this->project}/importmap.php", "<?php\n\nreturn [\n    'app' => ['path' => './assets/app.js', 'entrypoint' => true],\n];\n"),
        };
    }

    $findings = $this::findings(new StimulusSetupCheck(), $this->project);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain(...$named)
        ->and(mb_substr_count($findings[0]->message . $findings[0]->fix, 'recipes:install'))->toBe(1);
})->with([
    'the bootstrap file' => [['bootstrap'], ['assets/stimulus_bootstrap.js']],
    'the stimulus-bundle entry' => [['entry'], ['@symfony/stimulus-bundle']],
    'both' => [['bootstrap', 'entry'], ['assets/stimulus_bootstrap.js', '@symfony/stimulus-bundle']],
]);

it('names the file and the entry to create by hand for an application without Flex', function (): void {
    unlink("{$this->project}/assets/stimulus_bootstrap.js");

    $findings = $this::findings(new StimulusSetupCheck(), $this->project);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->fix)->toContain('Without Flex', 'assets/stimulus_bootstrap.js', "import { startStimulusApp } from '@symfony/stimulus-bundle';", 'startStimulusApp();', "'@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js']");
});

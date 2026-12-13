<?php

declare(strict_types=1);

use Sylament\Panels\Checks\ControllerRegistrationCheck;
use Sylament\Panels\Checks\Finding;
use Sylament\Panels\Checks\PackageImportCheck;
use Sylament\Panels\Checks\Severity;
use Sylament\Panels\Checks\SymfonyUxKeywordCheck;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Panels\Checks\ControllersReadingCheck;
use Sylament\Tests\Fixtures\Panels\Checks\FindingCheck;
use Sylament\Tests\Fixtures\Panels\Checks\PanelsReadingCheck;
use Sylament\Tests\Fixtures\Panels\Checks\RoutesReadingCheck;
use Sylament\Tests\Fixtures\Panels\Checks\ThrowingCheck;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-runner';
    $this->writeCheckProject($this->project);
    $this->output = new BufferedOutput();
    $this->io = new SymfonyStyle(new ArrayInput([]), $this->output);
    $this->display = fn(): string => (string) preg_replace('/\s+/', ' ', $this->output->fetch());
    $this->run = fn(array $checks, ?PanelRegistry $panels = null): array => $this::checkRunner($this->project, panelRegistry: $panels ?? new PanelRegistry([]), checks: $checks)->run($this->io);
});

it('prints each finding with its message and repair under its severity, errors first, and returns them in that order', function (): void {
    $findings = ($this->run)([
        new FindingCheck([new Finding(Severity::Note, 'A note.', 'Note fix.'), new Finding(Severity::Warning, 'A warning.', 'Warning fix.')]),
        new FindingCheck([new Finding(Severity::Error, 'An error.', 'Error fix.')]),
    ]);

    expect(array_map(static fn(Finding $finding): Severity => $finding->severity, $findings))->toBe([Severity::Error, Severity::Warning, Severity::Note])
        ->and(($this->display)())->toMatch('/\[ERROR\] An error\. Error fix\..*\[WARNING\] A warning\. Warning fix\..*\[NOTE\] A note\..*Note fix\./');
});

it('turns a check that throws into one error naming it and runs the checks after it', function (): void {
    $findings = ($this->run)([new ThrowingCheck(), new FindingCheck([new Finding(Severity::Warning, 'A warning.', 'Warning fix.')])]);

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toBe('The check ThrowingCheck failed: The importmap closure is broken.')
        ->and($findings[1]->message)->toBe('A warning.');
});

it('prints the trace of the exception a check throws at -vvv and keeps it on its finding', function (int $verbosity, bool $printsTrace): void {
    $output = new BufferedOutput($verbosity);

    $findings = $this::checkRunner($this->project, panelRegistry: new PanelRegistry([]), checks: [new ThrowingCheck()])->run(new SymfonyStyle(new ArrayInput([]), $output));
    $display = (string) preg_replace('/\s+/', ' ', $output->fetch());

    expect($display)->toContain('failed: The importmap closure is broken.')
        ->and(str_contains($display, 'ThrowingCheck.php'))->toBe($printsTrace)
        ->and(str_contains($display, 'RuntimeException'))->toBe($printsTrace)
        ->and($findings[0]->cause)->toBeInstanceOf(RuntimeException::class);
})->with([
    'at -vv' => [OutputInterface::VERBOSITY_VERY_VERBOSE, false],
    'at -vvv' => [OutputInterface::VERBOSITY_DEBUG, true],
]);

it('reports a source that fails once, naming the checks it skipped, and still runs the checks that do not need it', function (): void {
    $broken = new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            throw new RuntimeException('The admin provider is broken.');
        }
    }]);

    $findings = ($this->run)([new PanelsReadingCheck(), new RoutesReadingCheck(), new FindingCheck([new Finding(Severity::Warning, 'A warning.', 'Warning fix.')])], $broken);

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toBe('The panels could not be built: The admin provider is broken.')
        ->and($findings[0]->fix)->toBe('Fix the cause; these checks, which need it, did not run: PanelsReadingCheck, RoutesReadingCheck.')
        ->and($findings[1]->message)->toBe('A warning.');
});

it("reports a package whose assets/package.json cannot be read once, as a warning for a plugin and an error for a Sylament package, and still checks every other package", function (string $broken, Severity $severity): void {
    $this->dumpProjectFiles($this->project, [
        'vendor/sylament/forms/assets/package.json' => json_encode(['symfony' => ['controllers' => ['select' => ['enabled' => true, 'fetch' => 'eager']]]], JSON_THROW_ON_ERROR),
        "vendor/{$broken}/assets/package.json" => '{"symfony": ',
    ]);
    $packages = [
        'sylament/forms' => ['type' => 'symfony-bundle'],
        'sylament/tables' => ['type' => 'symfony-bundle'],
        'acme/fake-plugin' => ['type' => 'symfony-bundle', 'requires' => ['sylament/forms']],
    ];
    $runner = $this::checkRunner($this->project, $packages, new PanelRegistry([]), checks: [new ControllerRegistrationCheck(), new PackageImportCheck(), new SymfonyUxKeywordCheck()]);

    $findings = $runner->run($this->io);
    $unreadable = array_values(array_filter($findings, static fn(Finding $finding): bool => str_contains($finding->message, 'could not be read')));
    $others = array_values(array_filter($findings, static fn(Finding $finding): bool => ! str_contains($finding->message, 'could not be read')));

    expect($unreadable)->toHaveCount(1)
        ->and($unreadable[0]->severity)->toBe($severity)
        ->and($unreadable[0]->message)->toContain("The assets/package.json of {$broken} could not be read")
        ->and(array_map(static fn(Finding $finding): string => $finding->message, $others))->toHaveCount(1)->each->toContain('select controller of sylament/forms');
})->with([
    'a plugin' => ['acme/fake-plugin', Severity::Warning],
    'a Sylament package' => ['sylament/tables', Severity::Error],
]);

it('reads every source afresh on each run, so a second run sees what the first run left behind', function (): void {
    $runner = $this::checkRunner($this->project, panelRegistry: new PanelRegistry([]), checks: [new ControllersReadingCheck()]);

    $before = $runner->run($this->io);
    file_put_contents("{$this->project}/assets/controllers.json", json_encode(['controllers' => ['@sylament/forms' => []]], JSON_THROW_ON_ERROR));
    $after = $runner->run($this->io);

    expect($before[0]->message)->toBe('Registered: ')
        ->and($after[0]->message)->toBe('Registered: @sylament/forms');
});

it('runs only the checks it is handed when it is handed some', function (): void {
    $runner = $this::checkRunner($this->project, panelRegistry: new PanelRegistry([]), checks: [new FindingCheck([new Finding(Severity::Warning, 'A warning.', 'Warning fix.')])]);

    expect($runner->run($this->io, [new FindingCheck([])]))->toBe([])
        ->and($runner->run($this->io))->toHaveCount(1);
});

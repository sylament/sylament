<?php

declare(strict_types=1);

use Sylament\Panels\Checks\AccountUserClassCheck;
use Sylament\Panels\Checks\PanelCheckRunner;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Support\Commands\CheckCommand;
use Sylament\Tests\Fixtures\Panels\Checks\PanelsReadingCheck;
use Sylament\Tests\Fixtures\Panels\Checks\SecurityReadingCheck;
use Sylament\Tests\Fixtures\Support\Checks\FindingCheck;
use Sylament\Tests\Fixtures\Support\Checks\RoutesReadingCheck;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PropertyAccess\PropertyAccess;

it('reports a provider that throws once, as the panels, naming the checks of the panels and the routes it skipped', function (): void {
    $project = WorkerDirectory::path() . '/storage/panel-check-runner';
    $this->writeCheckProject($project);
    $broken = new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            throw new RuntimeException('The admin provider is broken.');
        }
    }]);

    $findings = $this::panelCheckRunner($project, panelRegistry: $broken, checks: [new PanelsReadingCheck(), new RoutesReadingCheck(), new FindingCheck([new Finding(Severity::Warning, 'A warning.', 'Warning fix.')])])
        ->run(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()));

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toBe('The panels could not be built: The admin provider is broken.')
        ->and($findings[0]->fix)->toBe('Fix the cause; these checks, which need it, did not run: panels, routes.')
        ->and($findings[1]->message)->toBe('A warning.');
});

it("runs the panels' checks beside support's in the kernel's sylament:check", function (): void {
    $runner = $this::getContainer()->get('sylament_support.check_runner');
    $tester = new CommandTester(new CheckCommand($runner));

    $exitCode = $tester->execute([]);

    expect($runner)->toBeInstanceOf(PanelCheckRunner::class)
        ->and($exitCode)->toBe(Command::FAILURE)
        ->and((string) preg_replace('/\s+/', ' ', $tester->getDisplay()))->toContain('assets/controllers.json lacks', 'Panel "spa" enables spa()');
});

it("hands its checks the kernel's firewalls and access_control rules", function (): void {
    $findings = $this::getContainer()->get('sylament_support.check_runner')->run(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()), [new SecurityReadingCheck()]);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toBe('signin_desk: PUBLIC_ACCESS');
});

it("hands its checks the classes of the kernel's entity providers", function (): void {
    $findings = $this::getContainer()->get('sylament_support.check_runner')->run(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()), [new AccountUserClassCheck(PropertyAccess::createPropertyAccessor())]);

    expect($findings)->toBe([]);
});

<?php

declare(strict_types=1);

use Sylament\Panels\Checks\AccountLimiterLockCheck;
use Sylament\Panels\Checks\AccountUserClassCheck;
use Sylament\Panels\Checks\PanelCheckRunner;
use Sylament\Panels\Checks\TrustedHostsCheck;
use Sylament\Panels\DependencyInjection\Compiler\UserClassPass;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\SylamentPanelsBundle;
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
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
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

    expect(array_filter($findings, static fn(Finding $finding): bool => str_contains($finding->message, '"account-desk"')))->toBe([]);
});

it('hands its checks the trusted hosts and the lock factory the container has', function (array $trustedHosts, bool $hasLockFactory, int $count): void {
    $parameters = new ParameterBag([
        'kernel.environment' => 'test',
        'kernel.bundles' => [],
        'kernel.debug' => true,
        'kernel.project_dir' => WorkerDirectory::path() . '/storage/panel-check-wiring',
        'kernel.trusted_hosts' => $trustedHosts,
        UserClassPass::PARAMETER => [],
    ]);
    $loaded = new ContainerBuilder($parameters);
    new SylamentPanelsBundle()->getContainerExtension()?->load([], $loaded);

    $container = new ContainerBuilder($parameters);
    $definition = $loaded->getDefinition('sylament_panels.check_runner')->setDecoratedService(null)->setPublic(true);
    $container->setDefinition('sylament_panels.check_runner', $definition);
    $services = [
        'asset_mapper.importmap.config_reader' => $this::getContainer()->get('asset_mapper.importmap.config_reader'),
        'asset_mapper.repository' => $this::getContainer()->get('asset_mapper.repository'),
        'router' => $this::getContainer()->get('router'),
        PanelRegistry::class => $this::panelRegistryOf(Panel::make()->id('mail')->passwordReset()),
    ];

    foreach (array_keys($services) as $id) {
        $container->register($id)->setSynthetic(true)->setPublic(true);
    }

    if ($hasLockFactory) {
        $container->register('lock.factory', stdClass::class);
    }

    $container->compile();

    foreach ($services as $id => $service) {
        $container->set($id, $service);
    }

    $findings = $container->get('sylament_panels.check_runner')->run(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()), [new TrustedHostsCheck(), new AccountLimiterLockCheck()]);

    expect($findings)->toHaveCount($count);
})->with([
    'both, which silence their checks' => [['^example\.test$'], true, 0],
    'neither' => [[], false, 2],
]);

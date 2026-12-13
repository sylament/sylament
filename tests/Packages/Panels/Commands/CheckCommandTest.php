<?php

declare(strict_types=1);

use Sylament\Panels\Commands\CheckCommand;
use Sylament\Panels\Panel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-command';
    $this->writeCheckProject($this->project);
    $this->tester = fn(array $packages = [], ?Panel $panel = null): CommandTester => new CommandTester(new CheckCommand($this::checkRunner(
        $this->project,
        $packages,
        $this::panelRegistryOf(...($panel instanceof Panel ? [$panel] : [])),
        bundles: ['MakerBundle' => MakerBundle::class],
    )));
    $this->display = static fn(CommandTester $tester): string => (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
    $this->tree = function (): array {
        $files = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->project, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $file) {
            $files[mb_substr((string) $file, mb_strlen($this->project) + 1)] = $file->isDir() ? 'dir' : [sha1_file((string) $file), $file->getMTime(), $file->getPerms()];
        }

        ksort($files);

        return $files;
    };
});

it('prints that Sylament is set up and exits with success when no check finds anything', function (): void {
    $tester = ($this->tester)();

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('Sylament is set up');
});

it('exits with failure when a check finds an error, printing it and no all-clear', function (): void {
    unlink("{$this->project}/assets/stimulus_bootstrap.js");
    $tester = ($this->tester)();

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain('[ERROR]', 'assets/stimulus_bootstrap.js is missing')
        ->not->toContain('Sylament is set up');
});

it('exits with failure when importmap.php lacks the entry UX LiveComponent declares, since no controller then loads', function (): void {
    $this->dumpProjectFiles($this->project, ['vendor/symfony/ux-live-component/assets/package.json' => json_encode(['symfony' => ['importmap' => ['@symfony/ux-live-component' => 'path:%PACKAGE%/dist/live_controller.js']]], JSON_THROW_ON_ERROR)]);
    $tester = ($this->tester)(['symfony/ux-live-component' => []]);

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain('[ERROR]', 'importmap.php has no @symfony/ux-live-component entry')
        ->not->toContain('Sylament is set up');
});

it('exits with success when the checks find only warnings and notes, printing each', function (): void {
    $this->dumpProjectFiles($this->project, ['vendor/acme/fake-plugin/assets/package.json' => json_encode(['symfony' => ['controllers' => ['ticker' => ['enabled' => true, 'fetch' => 'eager']]]], JSON_THROW_ON_ERROR)]);
    $tester = new CommandTester(new CheckCommand($this::checkRunner($this->project, ['acme/fake-plugin' => ['type' => 'symfony-bundle', 'requires' => ['sylament/forms'], 'keywords' => ['symfony-ux']]], $this::panelRegistryOf())));

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('[WARNING]', 'ticker controller of acme/fake-plugin', '[NOTE]', 'symfony/maker-bundle is not installed')
        ->not->toContain('Sylament is set up');
});

it('changes nothing in the project it checks, whatever it finds', function (): void {
    $this->dumpProjectFiles($this->project, [
        'vendor/acme/fake-plugin/assets/package.json' => json_encode(['symfony' => ['controllers' => ['ticker' => ['enabled' => true, 'fetch' => 'eager']]]], JSON_THROW_ON_ERROR),
        'translations/sylament-actions.sk.yaml' => "create:\n    label: 'Vytvoriť {label}'\n",
        'vendor/sylament/actions/translations/sylament-actions+intl-icu.en.yaml' => "create:\n    label: 'New {label}'\n",
        'importmap.php' => "<?php\n\nreturn [\n    'app' => ['path' => './assets/app.js', 'entrypoint' => true],\n];\n",
    ]);
    unlink("{$this->project}/assets/controllers.json");
    $before = ($this->tree)();
    $tester = ($this->tester)(['acme/fake-plugin' => ['type' => 'symfony-bundle', 'requires' => ['sylament/forms'], 'keywords' => []], 'sylament/actions' => ['type' => 'symfony-bundle']], Panel::make()->id('shop'));

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain('Panel "shop" loads the importmap entrypoint', 'assets/controllers.json is missing', 'translations/sylament-actions.sk.yaml', '@symfony/stimulus-bundle')
        ->and(($this->tree)())->toBe($before);
});

it("is registered as sylament:check and runs the bundle's checks, never a class an application writes to implement Check", function (): void {
    $command = $this::getContainer()->get('console.command_loader')->get('sylament:check')->getCommand();
    $tester = new CommandTester($command);

    $exitCode = $tester->execute([]);

    expect($command)->toBeInstanceOf(CheckCommand::class)
        ->and($exitCode)->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain('assets/controllers.json lacks')
        ->not->toContain('An application check ran.');
});

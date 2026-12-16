<?php

declare(strict_types=1);

use App\Panels\JournalPanelProvider;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Colors\Color;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\Yaml\Yaml;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/panel-install';
    $this->importmap = <<<'PHP'
        <?php

        return [
            'app' => [
                'path' => './assets/app.js',
                'entrypoint' => true,
            ],
            '@symfony/stimulus-bundle' => [
                'path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js',
            ],
        ];

        PHP;

    $filesystem = new Filesystem();
    $filesystem->dumpFile("{$this->project}/importmap.php", $this->importmap);
    $filesystem->dumpFile("{$this->project}/assets/app.js", "import './stimulus_bootstrap.js';\n");
    $filesystem->dumpFile("{$this->project}/assets/stimulus_bootstrap.js", "import { startStimulusApp } from '@symfony/stimulus-bundle';\n\nstartStimulusApp();\n");
    $filesystem->dumpFile("{$this->project}/assets/controllers.json", "{\n    \"controllers\": {},\n    \"entrypoints\": []\n}\n");

    $this->display = static fn(CommandTester $tester): string => (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
    $this->package = function (string $name, array $symfony, array $files = []) use ($filesystem): void {
        $filesystem->dumpFile("{$this->project}/vendor/{$name}/assets/package.json", json_encode(['name' => "@{$name}", 'symfony' => $symfony], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        foreach ($files as $path => $contents) {
            $filesystem->dumpFile("{$this->project}/vendor/{$name}/assets/{$path}", $contents);
        }
    };
    $this->packages = function (): array {
        ($this->package)('acme/widgets', ['importmap' => ['left-pad' => '^1.3.0'], 'controllers' => ['chart' => ['enabled' => true, 'fetch' => 'eager']]]);
        ($this->package)('sylament/forms', [
            'controllers' => [
                'file-upload' => ['main' => 'dist/controllers/file_upload_controller.js', 'fetch' => 'lazy', 'enabled' => true],
                'select' => ['main' => 'dist/controllers/select_controller.js', 'fetch' => 'eager', 'enabled' => true],
            ],
            'importmap' => ['@hotwired/stimulus' => '^3.0.0', 'sortablejs' => '^1.15.7', 'filepond' => '^4.32.12'],
        ]);
        ($this->package)('sylament/support', [
            'controllers' => ['modal' => ['main' => 'dist/controllers/modal_controller.js', 'fetch' => 'eager', 'enabled' => true]],
            'importmap' => ['@hotwired/stimulus' => '^3.0.0', '@sylament/support' => 'path:%PACKAGE%/dist/utils/index.js', 'sortablejs' => '^1.15.7'],
        ], ['dist/utils/index.js' => "export {};\n"]);
        ($this->package)('symfony/stimulus-bundle', ['importmap' => ['@hotwired/stimulus' => '^3.0.0', '@symfony/stimulus-bundle' => 'path:%PACKAGE%/dist/loader.js']], ['dist/loader.js' => "export {};\n"]);
        ($this->package)('symfony/ux-live-component', [
            'controllers' => ['live' => ['main' => 'dist/live_controller.js', 'fetch' => 'eager', 'enabled' => true, 'autoimport' => ['@symfony/ux-live-component/dist/live.min.css' => true]]],
            'importmap' => ['@hotwired/stimulus' => '^3.0.0', '@symfony/ux-live-component' => 'path:%PACKAGE%/dist/live_controller.js'],
        ], ['dist/live_controller.js' => "export {};\n"]);

        return ['acme/widgets', 'sylament/forms', 'sylament/support', 'symfony/stimulus-bundle', 'symfony/ux-live-component'];
    };
    $this->files = function (): array {
        $files = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->project, FilesystemIterator::SKIP_DOTS)) as $file) {
            $files[mb_substr((string) $file, mb_strlen($this->project) + 1)] = file_get_contents((string) $file);
        }

        ksort($files);

        return $files;
    };
});

it('creates the panel entry, declares it in the import map and imports the panel routes', function (): void {
    $tester = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]));

    expect($tester->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(file_get_contents("{$this->project}/assets/sylament.js"))->toBe("import './stimulus_bootstrap.js';\n")
        ->and(require "{$this->project}/importmap.php")->toEqual([
            'app' => ['path' => './assets/app.js', 'entrypoint' => true],
            '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
            'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true],
        ])
        ->and(Yaml::parseFile("{$this->project}/config/routes/sylament_panels.yaml"))->toBe(['sylament_panels' => ['resource' => 'sylament_panels.route_loader', 'type' => 'service']])
        ->and(($this->display)($tester))->toContain('importmap.php was regenerated')
        ->not->toContain('ux_live_component')
        ->not->toContain('controllers.json');
});

it('declares the panel entry again when the import map holds it without the entrypoint flag', function (): void {
    file_put_contents("{$this->project}/importmap.php", str_replace("];\n", "    'sylament' => [\n        'path' => './assets/sylament.js',\n    ],\n];\n", $this->importmap));

    $tester = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]));

    expect($tester->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and((require "{$this->project}/importmap.php")['sylament'])->toEqual(['path' => './assets/sylament.js', 'entrypoint' => true])
        ->and(($this->display)($tester))->toContain('Declared the "sylament" entrypoint')
        ->not->toContain('Skipped the "sylament" entrypoint');
});

it('creates a panel provider under the id it is given, its first letter lowercased, the default panel when the application has none, painting Plum as its primary', function (string $answer, string $id, string $class, bool $first): void {
    $tester = $this->panelInstallCommand($this->project, panelRegistry: $first ? new PanelRegistry([]) : null);
    $tester->setInputs([$answer]);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    require_once "{$this->project}/src/Panels/{$class}.php";
    $provider = 'App\\Panels\\' . $class;
    $panel = new $provider()->panel(Panel::make());

    expect($panel->getId())->toBe($id)
        ->and($panel->getPath())->toBe($id)
        ->and($panel->isDefault())->toBe($first)
        ->and($panel->getColors())->toBe(['primary' => Color::Plum]);
})->with([
    'the first panel' => ['billing', 'billing', 'BillingPanelProvider', true],
    'a panel beside others' => ['back-office', 'back-office', 'BackOfficePanelProvider', false],
    'a capitalized answer' => ['Reports', 'reports', 'ReportsPanelProvider', false],
]);

it('writes the panel provider and the routes file that the installation page shows', function (): void {
    $tester = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]));
    $tester->setInputs(['admin']);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    $page = DocumentationFiles::repositoryRoot() . '/docs/public/getting-started/installation';

    expect(file_get_contents("{$page}/panel-provider.php"))->toBe(file_get_contents("{$this->project}/src/Panels/AdminPanelProvider.php") . "\nreturn AdminPanelProvider::class;\n")
        ->and(file_get_contents("{$page}.md"))->toContain("```yaml\n# config/routes/sylament_panels.yaml\n" . file_get_contents("{$this->project}/config/routes/sylament_panels.yaml") . "```\n");
});

it('writes the discovery calls of the directories and namespaces its panel owns, before the pages, the default panel with no panel id in them', function (string $id, string $class, bool $first, string $directory, string $namespace): void {
    $tester = $this->panelInstallCommand($this->project, panelRegistry: $first ? new PanelRegistry([]) : null);
    $tester->setInputs([$id]);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    require_once "{$this->project}/src/Panels/{$class}.php";
    $provider = 'App\\Panels\\' . $class;
    $panel = new $provider()->panel(Panel::make());
    $source = (string) file_get_contents("{$this->project}/src/Panels/{$class}.php");

    expect($panel->getResourceDirectories())->toBe(["{$this->project}/src/Sylament/{$directory}Resources"])
        ->and($panel->getResourceNamespaces())->toBe(["App\\Sylament\\{$namespace}Resources"])
        ->and($panel->getPageDirectories())->toBe(["{$this->project}/src/Sylament/{$directory}Pages"])
        ->and($panel->getPageNamespaces())->toBe(["App\\Sylament\\{$namespace}Pages"])
        ->and($source)->toContain("->discoverResources(in: dirname(__DIR__) . '/Sylament/{$directory}Resources', for: 'App\\Sylament\\{$namespace}Resources')")
        ->and(mb_strpos($source, '->discoverPages('))->toBeLessThan((int) mb_strpos($source, '->pages('));
})->with([
    'the default panel' => ['catalogue', 'CataloguePanelProvider', true, '', ''],
    'a panel beside others' => ['press-room', 'PressRoomPanelProvider', false, 'PressRoom/', 'PressRoom\\'],
]);

it("refuses a panel beside the default one under an id whose directory is the default panel's, before it writes the provider", function (string $id): void {
    $command = $this->panelInstaller($this->project);
    $io = new SymfonyStyle(new ArrayInput([]), new BufferedOutput());

    expect(fn() => $command->generatePanel($io, $id))->toThrow(RuntimeException::class, 'inside the one the default panel discovers')
        ->and(file_exists("{$this->project}/src/Panels/" . ucfirst($id) . 'PanelProvider.php'))->toBeFalse();
})->with(['resources', 'pages', 'RESOURCES', 'Pages', 're-sources', 'pA_ges']);

it('accepts the default panel under an id the other panels may not use', function (): void {
    $command = $this->panelInstaller($this->project, panelRegistry: new PanelRegistry([]));
    $command->generatePanel(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()), 'pages');

    expect("{$this->project}/src/Panels/PagesPanelProvider.php")->toBeFile();
});

it('fails with the collision message when the provider exists and fail mode is on, overwriting it only when forced', function (): void {
    $command = $this->panelInstaller($this->project);
    $io = new SymfonyStyle(new ArrayInput([]), new BufferedOutput());
    $command->generatePanel($io, 'archive');
    new Filesystem()->dumpFile("{$this->project}/src/Panels/ArchivePanelProvider.php", "<?php // edited\n");

    expect(fn() => $command->generatePanel($io, 'archive', failIfExists: true))->toThrow(RuntimeException::class, 'src/Panels/ArchivePanelProvider.php already exists: run the command again with --force to overwrite it.')
        ->and(file_get_contents("{$this->project}/src/Panels/ArchivePanelProvider.php"))->toBe("<?php // edited\n");

    $command->generatePanel($io, 'archive', isForced: true, failIfExists: true);

    expect(file_get_contents("{$this->project}/src/Panels/ArchivePanelProvider.php"))->toContain('->discoverResources(');
});

it('refuses an id that ends in a line break, which a question never passes but a caller of generatePanel() can', function (): void {
    $command = $this->panelInstaller($this->project, panelRegistry: new PanelRegistry([]));

    expect(fn() => $command->generatePanel(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()), "ledger\n"))->toThrow(RuntimeException::class, 'The ID must start with a letter')
        ->and("{$this->project}/src/Panels")->not->toBeDirectory();
});

it('asks for the panel id again after an answer that is no id', function (): void {
    $tester = $this->panelInstallCommand($this->project);
    $tester->setInputs(['9-lives', 'ledger']);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('The ID must start with a letter')
        ->and(file_exists("{$this->project}/src/Panels/LedgerPanelProvider.php"))->toBeTrue();
});

it('asks for the panel id on a rerun before it skips the existing provider', function (): void {
    $first = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]));
    $first->setInputs(['admin']);

    expect($first->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    $provider = (string) file_get_contents("{$this->project}/src/Panels/AdminPanelProvider.php");
    $rerun = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel->id('admin')->path('admin')->default();
        }
    }]));
    $rerun->setInputs(['admin']);

    expect($rerun->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    $display = ($this->display)($rerun);
    $asked = mb_strpos($display, "What is the panel's ID?");
    $skipped = mb_strpos($display, 'Skipped src/Panels/AdminPanelProvider.php: it already exists.');

    expect($asked)->toBeInt()
        ->and($skipped)->toBeInt()
        ->and($asked)->toBeLessThan($skipped)
        ->and(file_get_contents("{$this->project}/src/Panels/AdminPanelProvider.php"))->toBe($provider);
});

it('refuses an id another provider already registers, before it writes the provider', function (): void {
    expect(fn(): int => $this->panelInstallCommand($this->project)->execute(['--panels' => true], ['interactive' => false]))->toThrow(RuntimeException::class, 'already registers a panel under the ID "admin"')
        ->and(file_exists("{$this->project}/src/Panels/AdminPanelProvider.php"))->toBeFalse();
});

it('keeps the default panel the default when --force regenerates its provider', function (): void {
    new Filesystem()->dumpFile("{$this->project}/src/Panels/JournalPanelProvider.php", "<?php // edited\n");
    $tester = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel->id('journal')->default();
        }
    }]));
    $tester->setInputs(['journal']);

    expect($tester->execute(['--panels' => true, '--force' => true]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('Overwrote src/Panels/JournalPanelProvider.php');

    require_once "{$this->project}/src/Panels/JournalPanelProvider.php";

    expect(new JournalPanelProvider()->panel(Panel::make())->isDefault())->toBeTrue();
});

it('overwrites what it creates only under --force', function (): void {
    $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true], ['interactive' => false]);
    $installed = ($this->files)();
    $filesystem = new Filesystem();
    $filesystem->dumpFile("{$this->project}/assets/sylament.js", "// edited\n");
    $filesystem->dumpFile("{$this->project}/config/routes/sylament_panels.yaml", "# edited\n");
    $filesystem->dumpFile("{$this->project}/src/Panels/AdminPanelProvider.php", "<?php // edited\n");
    $filesystem->dumpFile("{$this->project}/importmap.php", str_replace("'./assets/sylament.js'", "'./assets/admin.js'", $installed['importmap.php']));

    $edited = ($this->files)();

    expect(require "{$this->project}/importmap.php")->toMatchArray(['sylament' => ['path' => './assets/admin.js', 'entrypoint' => true]])
        ->and($this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($edited)
        ->and($this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true, '--force' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($installed);
});

it("ends with one error naming the cause and the repair when declaring the entrypoint fails to download the import map's packages", function (): void {
    file_put_contents("{$this->project}/importmap.php", str_replace('];', "    'sortablejs' => [\n        'version' => '1.15.7',\n    ],\n];", $this->importmap));
    $failure = new TransportException('Failed to connect to cdn.jsdelivr.net port 443 after 3 ms: Could not connect to server.');

    $tester = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]), downloadFailure: $failure);

    expect($tester->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::FAILURE)
        ->and(mb_substr_count(($this->display)($tester), $failure->getMessage()))->toBe(1)
        ->and(($this->display)($tester))->toContain('run sylament:install again')
        ->and(file_get_contents("{$this->project}/assets/sylament.js"))->toBe("import './stimulus_bootstrap.js';\n")
        ->and("{$this->project}/config/routes/sylament_panels.yaml")->not->toBeFile()
        ->and("{$this->project}/src/Panels")->not->toBeDirectory();
});

it('writes nothing of a panel on a run without --panels, --scaffold included', function (array $options): void {
    $tester = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]));

    expect($tester->execute($options, ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and("{$this->project}/assets/sylament.js")->not->toBeFile()
        ->and("{$this->project}/config/routes/sylament_panels.yaml")->not->toBeFile()
        ->and("{$this->project}/src/Panels")->not->toBeDirectory()
        ->and(require "{$this->project}/importmap.php")->not->toHaveKey('sylament');
})->with([
    'no option' => [[]],
    '--scaffold' => [['--scaffold' => true]],
]);

it('writes no file of a panel when a library cannot be resolved, since the import map sync runs first', function (): void {
    $failure = new TransportException('Failed to connect to data.jsdelivr.com port 443 after 3 ms: Could not connect to server.');

    $tester = $this->panelInstallCommand($this->project, panelRegistry: new PanelRegistry([]), packages: ($this->packages)(), resolveFailure: $failure);

    expect($tester->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain($failure->getMessage())
        ->and("{$this->project}/assets/sylament.js")->not->toBeFile()
        ->and("{$this->project}/config/routes/sylament_panels.yaml")->not->toBeFile()
        ->and("{$this->project}/src/Panels")->not->toBeDirectory();
});

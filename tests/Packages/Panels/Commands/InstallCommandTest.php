<?php

declare(strict_types=1);

use App\Panels\JournalPanelProvider;
use Sylament\Panels\Commands\InstallCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Colors\Color;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\AssetMapper\Exception\RuntimeException as AssetMapperRuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;
use Symfony\Component\Yaml\Yaml;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/install';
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
    $tester = $this->installCommand($this->project);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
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

    $tester = $this->installCommand($this->project);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and((require "{$this->project}/importmap.php")['sylament'])->toEqual(['path' => './assets/sylament.js', 'entrypoint' => true])
        ->and(($this->display)($tester))->toContain('Declared the "sylament" entrypoint')
        ->not->toContain('Skipped the "sylament" entrypoint');
});

it('changes no file on a second run, though it resolves the declared libraries again', function (): void {
    $packages = ($this->packages)();
    $calls = new ArrayObject();
    $this->installCommand($this->project, panelRegistry: new PanelRegistry([]), packages: $packages, calls: $calls)->execute(['--panels' => true], ['interactive' => false]);
    $before = ($this->files)();

    $tester = $this->installCommand($this->project, panelRegistry: new PanelRegistry([]), packages: $packages, calls: $calls);

    expect($tester->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($before)
        ->and($calls->getArrayCopy())->toBe([
            'resolve @hotwired/stimulus@^3.0.0 sortablejs@^1.15.7 filepond@^4.32.12',
            'download @hotwired/stimulus sortablejs filepond',
            'resolve @hotwired/stimulus@^3.0.0 sortablejs@^1.15.7 filepond@^4.32.12',
        ])
        ->and(($this->display)($tester))->toContain('Skipped the "sylament" entrypoint')
        ->not->toContain('Added to assets/controllers.json');
});

it('fails naming each missing piece of the Stimulus setup and advising the recipe once, before it writes anything', function (array $missing): void {
    foreach ($missing as $piece) {
        match ($piece) {
            'assets/stimulus_bootstrap.js' => unlink("{$this->project}/assets/stimulus_bootstrap.js"),
            '@symfony/stimulus-bundle' => file_put_contents("{$this->project}/importmap.php", "<?php\n\nreturn [\n    'app' => [\n        'path' => './assets/app.js',\n        'entrypoint' => true,\n    ],\n];\n"),
        };
    }
    $before = ($this->files)();

    $tester = $this->installCommand($this->project);

    expect($tester->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain(...$missing)
        ->and(mb_substr_count(($this->display)($tester), 'recipes:install'))->toBe(1)
        ->and(($this->files)())->toBe($before);
})->with([
    'the bootstrap file' => [['assets/stimulus_bootstrap.js']],
    'the stimulus-bundle import map entry' => [['@symfony/stimulus-bundle']],
    'both' => [['assets/stimulus_bootstrap.js', '@symfony/stimulus-bundle']],
]);

it('fails naming the missing live-component route, after it has written its files', function (): void {
    $tester = $this->installCommand($this->project, router: new Router(new ClosureLoader(), static fn(): RouteCollection => new RouteCollection()));

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain('ux_live_component')
        ->and("{$this->project}/config/routes/sylament_panels.yaml")->toBeFile();
});

it('fails naming controllers.json when it holds no valid JSON', function (): void {
    file_put_contents("{$this->project}/assets/controllers.json", '{"controllers": ');

    $tester = $this->installCommand($this->project);

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain('assets/controllers.json could not be read')
        ->toContain('is no valid JSON');
});

it("reads an empty controllers.json as one that imports nothing", function (): void {
    file_put_contents("{$this->project}/assets/controllers.json", '');

    $tester = $this->installCommand($this->project);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->not->toContain('controllers.json');
});

it('creates a panel provider under the id it is given, its first letter lowercased, the default panel when the application has none, painting Plum as its primary', function (string $answer, string $id, string $class, bool $first): void {
    $tester = $this->installCommand($this->project, panelRegistry: $first ? new PanelRegistry([]) : null);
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
    $tester = $this->installCommand($this->project, panelRegistry: new PanelRegistry([]));
    $tester->setInputs(['admin']);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    $page = DocumentationFiles::repositoryRoot() . '/docs/public/getting-started/installation';

    expect(file_get_contents("{$page}/panel-provider.php"))->toBe(file_get_contents("{$this->project}/src/Panels/AdminPanelProvider.php") . "\nreturn AdminPanelProvider::class;\n")
        ->and(file_get_contents("{$page}.md"))->toContain("```yaml\n# config/routes/sylament_panels.yaml\n" . file_get_contents("{$this->project}/config/routes/sylament_panels.yaml") . "```\n");
});

it('writes the discovery calls of the directories and namespaces its panel owns, before the pages, the default panel with no panel id in them', function (string $id, string $class, bool $first, string $directory, string $namespace): void {
    $tester = $this->installCommand($this->project, panelRegistry: $first ? new PanelRegistry([]) : null);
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
    $command = $this->installCommandObject($this->project);
    $io = new SymfonyStyle(new ArrayInput([]), new BufferedOutput());

    expect(fn() => $command->generatePanel($io, $id))->toThrow(RuntimeException::class, 'inside the one the default panel discovers')
        ->and(file_exists("{$this->project}/src/Panels/" . ucfirst($id) . 'PanelProvider.php'))->toBeFalse();
})->with(['resources', 'pages', 'RESOURCES', 'Pages', 're-sources', 'pA_ges']);

it('accepts the default panel under an id the other panels may not use', function (): void {
    $command = $this->installCommandObject($this->project, panelRegistry: new PanelRegistry([]));
    $command->generatePanel(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()), 'pages');

    expect("{$this->project}/src/Panels/PagesPanelProvider.php")->toBeFile();
});

it('fails with the collision message when the provider exists and fail mode is on, overwriting it only when forced', function (): void {
    $command = $this->installCommandObject($this->project);
    $io = new SymfonyStyle(new ArrayInput([]), new BufferedOutput());
    $command->generatePanel($io, 'archive');
    new Filesystem()->dumpFile("{$this->project}/src/Panels/ArchivePanelProvider.php", "<?php // edited\n");

    expect(fn() => $command->generatePanel($io, 'archive', failIfExists: true))->toThrow(RuntimeException::class, 'src/Panels/ArchivePanelProvider.php already exists: run the command again with --force to overwrite it.')
        ->and(file_get_contents("{$this->project}/src/Panels/ArchivePanelProvider.php"))->toBe("<?php // edited\n");

    $command->generatePanel($io, 'archive', isForced: true, failIfExists: true);

    expect(file_get_contents("{$this->project}/src/Panels/ArchivePanelProvider.php"))->toContain('->discoverResources(');
});

it('refuses an id that ends in a line break, which a question never passes but a caller of generatePanel() can', function (): void {
    $command = $this->installCommandObject($this->project, panelRegistry: new PanelRegistry([]));

    expect(fn() => $command->generatePanel(new SymfonyStyle(new ArrayInput([]), new BufferedOutput()), "ledger\n"))->toThrow(RuntimeException::class, 'The ID must start with a letter')
        ->and("{$this->project}/src/Panels")->not->toBeDirectory();
});

it('asks for the panel id again after an answer that is no id', function (): void {
    $tester = $this->installCommand($this->project);
    $tester->setInputs(['9-lives', 'ledger']);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('The ID must start with a letter')
        ->and(file_exists("{$this->project}/src/Panels/LedgerPanelProvider.php"))->toBeTrue();
});

it('asks for the panel id on a rerun before it skips the existing provider', function (): void {
    $first = $this->installCommand($this->project, panelRegistry: new PanelRegistry([]));
    $first->setInputs(['admin']);

    expect($first->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    $provider = (string) file_get_contents("{$this->project}/src/Panels/AdminPanelProvider.php");
    $rerun = $this->installCommand($this->project, panelRegistry: new PanelRegistry([new class extends PanelProvider {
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
    expect(fn(): int => $this->installCommand($this->project)->execute(['--panels' => true], ['interactive' => false]))->toThrow(RuntimeException::class, 'already registers a panel under the ID "admin"')
        ->and(file_exists("{$this->project}/src/Panels/AdminPanelProvider.php"))->toBeFalse();
});

it('keeps the default panel the default when --force regenerates its provider', function (): void {
    new Filesystem()->dumpFile("{$this->project}/src/Panels/JournalPanelProvider.php", "<?php // edited\n");
    $tester = $this->installCommand($this->project, panelRegistry: new PanelRegistry([new class extends PanelProvider {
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

it('prints the stylesheet line a base template lacks, and nothing for one that calls it', function (string $template, bool $printed): void {
    new Filesystem()->dumpFile("{$this->project}/templates/base.html.twig", $template);

    $tester = $this->installCommand($this->project);

    expect($tester->execute(['--scaffold' => true]))->toBe(Command::SUCCESS)
        ->and(str_contains(($this->display)($tester), '{{ sylament_styles() }}'))->toBe($printed)
        ->and(file_get_contents("{$this->project}/templates/base.html.twig"))->toBe($template);
})->with([
    'a template without the call' => ["<head>\n    {% block stylesheets %}{% endblock %}\n</head>\n", true],
    'a template that calls it' => ["<head>\n    {{ sylament_styles() }}\n</head>\n", false],
    'an empty template' => ['', true],
]);

it('overwrites what it creates only under --force', function (): void {
    $this->installCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true], ['interactive' => false]);
    $installed = ($this->files)();
    $filesystem = new Filesystem();
    $filesystem->dumpFile("{$this->project}/assets/sylament.js", "// edited\n");
    $filesystem->dumpFile("{$this->project}/config/routes/sylament_panels.yaml", "# edited\n");
    $filesystem->dumpFile("{$this->project}/src/Panels/AdminPanelProvider.php", "<?php // edited\n");
    $filesystem->dumpFile("{$this->project}/importmap.php", str_replace("'./assets/sylament.js'", "'./assets/admin.js'", $installed['importmap.php']));

    $edited = ($this->files)();

    expect(require "{$this->project}/importmap.php")->toMatchArray(['sylament' => ['path' => './assets/admin.js', 'entrypoint' => true]])
        ->and($this->installCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($edited)
        ->and($this->installCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true, '--force' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($installed);
});

it("adds each installed package's missing path entries and declared libraries to the import map, leaving every other entry as it is", function (): void {
    file_put_contents("{$this->project}/importmap.php", "<?php\n\nreturn " . var_export([
        'app' => ['path' => './assets/app.js', 'entrypoint' => true],
        '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
        'sortablejs' => ['version' => '1.14.0'],
        'my-lib' => ['path' => './assets/my-lib.js'],
    ], true) . ";\n");

    $tester = $this->installCommand($this->project, packages: ($this->packages)());

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(require "{$this->project}/importmap.php")->toEqual([
            'app' => ['path' => './assets/app.js', 'entrypoint' => true],
            '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
            'sortablejs' => ['version' => '1.15.7'],
            'my-lib' => ['path' => './assets/my-lib.js'],
            'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true],
            '@sylament/support' => ['path' => './vendor/sylament/support/assets/dist/utils/index.js'],
            '@symfony/ux-live-component' => ['path' => './vendor/symfony/ux-live-component/assets/dist/live_controller.js'],
            '@hotwired/stimulus' => ['version' => '3.0.0'],
            'filepond' => ['version' => '4.32.12'],
        ])
        ->and(file_get_contents("{$this->project}/assets/vendor/filepond/filepond.index.js"))->toBe("export default 'filepond@4.32.12';\n");
});

it('resolves every declared library in one call at its declared range, sending no path entry and no library of a package it does not synchronize', function (): void {
    $calls = new ArrayObject();
    $tester = $this->installCommand($this->project, packages: ($this->packages)(), calls: $calls);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and($calls->getArrayCopy())->toBe([
            'resolve @hotwired/stimulus@^3.0.0 sortablejs@^1.15.7 filepond@^4.32.12',
            'download @hotwired/stimulus sortablejs filepond',
        ])
        ->and(require "{$this->project}/importmap.php")->not->toHaveKey('left-pad');
});

it('leaves a declared library the application holds as a path entry to the application', function (): void {
    file_put_contents("{$this->project}/importmap.php", str_replace('];', "    'sortablejs' => [\n        'path' => './assets/local/sortable.js',\n    ],\n];", $this->importmap));
    $calls = new ArrayObject();

    $tester = $this->installCommand($this->project, packages: ($this->packages)(), calls: $calls);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and($calls->getArrayCopy())->toBe([
            'resolve @hotwired/stimulus@^3.0.0 filepond@^4.32.12',
            'download @hotwired/stimulus filepond',
        ])
        ->and((require "{$this->project}/importmap.php")['sortablejs'])->toBe(['path' => './assets/local/sortable.js']);
});

it("keeps a remote entry's package alias, entrypoint and esm flag when it requires the entry again", function (): void {
    file_put_contents("{$this->project}/importmap.php", "<?php\n\nreturn " . var_export([
        'app' => ['path' => './assets/app.js', 'entrypoint' => true],
        '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
        'sortablejs' => ['version' => '1.15.6', 'package_specifier' => 'sortablejs/modular/sortable.core.esm.js', 'entrypoint' => true],
        'filepond' => ['version' => '4.30.0', 'esm' => false],
    ], true) . ";\n");
    $calls = new ArrayObject();

    $tester = $this->installCommand($this->project, packages: ($this->packages)(), calls: $calls);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and($calls->getArrayCopy())->toContain('resolve @hotwired/stimulus@^3.0.0 sortablejs@^1.15.7 filepond@^4.32.12')
        ->and((require "{$this->project}/importmap.php")['sortablejs'])->toEqual(['version' => '1.15.7', 'package_specifier' => 'sortablejs/modular/sortable.core.esm.js', 'entrypoint' => true])
        ->and((require "{$this->project}/importmap.php")['filepond'])->toEqual(['version' => '4.32.12', 'esm' => false]);
});

it('keeps a controller the application disabled in controllers.json and fails its end-of-run check naming it', function (): void {
    file_put_contents("{$this->project}/assets/controllers.json", "{\n    \"controllers\": {\n        \"@sylament/forms\": {\n            \"select\": {\n                \"enabled\": false,\n                \"fetch\": \"lazy\"\n            }\n        }\n    },\n    \"entrypoints\": []\n}\n");

    $tester = $this->installCommand($this->project, packages: ($this->packages)());

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(json_decode((string) file_get_contents("{$this->project}/assets/controllers.json"), true, flags: JSON_THROW_ON_ERROR)['controllers']['@sylament/forms']['select'])->toBe(['enabled' => false, 'fetch' => 'lazy'])
        ->and(($this->display)($tester))->toContain('sets "enabled" to false for the select controller of sylament/forms');
});

it('adds each missing controller to controllers.json as its package declares it, autoimport included, and changes no entry the file holds', function (string $file, string $expected, string $added): void {
    file_put_contents("{$this->project}/assets/controllers.json", $file);

    $tester = $this->installCommand($this->project, packages: ($this->packages)());

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(file_get_contents("{$this->project}/assets/controllers.json"))->toBe($expected)
        ->and(($this->display)($tester))->toContain("Added to assets/controllers.json: {$added}.");
})->with([
    'a file holding entries' => [
        <<<'JSON'
            {
                "controllers": {
                    "@sylament/forms": {
                        "select": {
                            "enabled": true,
                            "fetch": "lazy"
                        }
                    },
                    "@acme/widgets": {
                        "chart": {
                            "enabled": true,
                            "fetch": "eager",
                            "autoimport": {}
                        }
                    }
                },
                "entrypoints": []
            }

            JSON,
        <<<'JSON'
            {
                "controllers": {
                    "@sylament/forms": {
                        "select": {
                            "enabled": true,
                            "fetch": "lazy"
                        },
                        "file-upload": {
                            "enabled": true,
                            "fetch": "lazy"
                        }
                    },
                    "@acme/widgets": {
                        "chart": {
                            "enabled": true,
                            "fetch": "eager",
                            "autoimport": {}
                        }
                    },
                    "@sylament/support": {
                        "modal": {
                            "enabled": true,
                            "fetch": "eager"
                        }
                    },
                    "@symfony/ux-live-component": {
                        "live": {
                            "enabled": true,
                            "fetch": "eager",
                            "autoimport": {
                                "@symfony/ux-live-component/dist/live.min.css": true
                            }
                        }
                    }
                },
                "entrypoints": []
            }

            JSON,
        '@sylament/forms/file-upload, @sylament/support/modal, @symfony/ux-live-component/live',
    ],
    "the recipe's empty list" => [
        "{\n    \"controllers\": [],\n    \"entrypoints\": []\n}\n",
        <<<'JSON'
            {
                "controllers": {
                    "@sylament/forms": {
                        "file-upload": {
                            "enabled": true,
                            "fetch": "lazy"
                        },
                        "select": {
                            "enabled": true,
                            "fetch": "eager"
                        }
                    },
                    "@sylament/support": {
                        "modal": {
                            "enabled": true,
                            "fetch": "eager"
                        }
                    },
                    "@symfony/ux-live-component": {
                        "live": {
                            "enabled": true,
                            "fetch": "eager",
                            "autoimport": {
                                "@symfony/ux-live-component/dist/live.min.css": true
                            }
                        }
                    }
                },
                "entrypoints": []
            }

            JSON,
        '@sylament/forms/file-upload, @sylament/forms/select, @sylament/support/modal, @symfony/ux-live-component/live',
    ],
    'an empty file' => [
        '',
        <<<'JSON'
            {
                "controllers": {
                    "@sylament/forms": {
                        "file-upload": {
                            "enabled": true,
                            "fetch": "lazy"
                        },
                        "select": {
                            "enabled": true,
                            "fetch": "eager"
                        }
                    },
                    "@sylament/support": {
                        "modal": {
                            "enabled": true,
                            "fetch": "eager"
                        }
                    },
                    "@symfony/ux-live-component": {
                        "live": {
                            "enabled": true,
                            "fetch": "eager",
                            "autoimport": {
                                "@symfony/ux-live-component/dist/live.min.css": true
                            }
                        }
                    }
                }
            }

            JSON,
        '@sylament/forms/file-upload, @sylament/forms/select, @sylament/support/modal, @symfony/ux-live-component/live',
    ],
]);

it('fails naming the part of controllers.json that holds no object, before it writes the file', function (string $file, string $message): void {
    file_put_contents("{$this->project}/assets/controllers.json", $file);

    expect(fn(): int => $this->installCommand($this->project, packages: ($this->packages)())->execute([]))->toThrow(RuntimeException::class, $message)
        ->and(file_get_contents("{$this->project}/assets/controllers.json"))->toBe($file);
})->with([
    'the file' => ["[\"@sylament/forms\"]\n", 'assets/controllers.json holds no object, so'],
    'the controllers key' => ["{\"controllers\": \"@sylament/forms\"}\n", 'assets/controllers.json holds no object under "controllers"'],
    "a package's key" => ["{\"controllers\": {\"@sylament/forms\": [\"select\"]}}\n", 'assets/controllers.json holds no object under "@sylament/forms"'],
]);

it('fails naming the missing controllers.json, adding no controller', function (): void {
    unlink("{$this->project}/assets/controllers.json");

    $tester = $this->installCommand($this->project, packages: ($this->packages)());

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(($this->display)($tester))->toContain('assets/controllers.json is missing')
        ->and(file_exists("{$this->project}/assets/controllers.json"))->toBeFalse();
});

it('refuses two Sylament packages that declare one library at different ranges, before it requires anything', function (): void {
    ($this->package)('sylament/forms', ['importmap' => ['sortablejs' => '^1.14.0']]);
    ($this->package)('sylament/support', ['importmap' => ['sortablejs' => '^1.15.7']]);
    $calls = new ArrayObject();

    expect(fn(): int => $this->installCommand($this->project, packages: ['sylament/forms', 'sylament/support'], calls: $calls)->execute([]))->toThrow(RuntimeException::class, 'sylament/support declares "sortablejs" at "^1.15.7" and sylament/forms at "^1.14.0"')
        ->and($calls->getArrayCopy())->toBe([])
        ->and(require "{$this->project}/importmap.php")->not->toHaveKey('sortablejs');
});

it("requires a library a UX package and a Sylament package both declare at the UX package's range", function (array $packages): void {
    ($this->package)('sylament/support', ['importmap' => ['@hotwired/stimulus' => '^3.0.0']]);
    ($this->package)('symfony/ux-live-component', ['importmap' => ['@hotwired/stimulus' => '^3.2.0']]);
    $calls = new ArrayObject();

    expect($this->installCommand($this->project, packages: $packages, calls: $calls)->execute([]))->toBe(Command::SUCCESS)
        ->and($calls->getArrayCopy())->toBe(['resolve @hotwired/stimulus@^3.2.0', 'download @hotwired/stimulus']);
})->with([
    'the Sylament package first' => [['sylament/support', 'symfony/ux-live-component']],
    'the UX package first' => [['symfony/ux-live-component', 'sylament/support']],
]);

it('refuses an import map declaration in a form it does not synchronize, naming the form', function (mixed $declaration, string $form): void {
    ($this->package)('sylament/support', ['importmap' => ['@sylament/support' => $declaration]]);

    expect(fn(): int => $this->installCommand($this->project, packages: ['sylament/support'])->execute([]))->toThrow(RuntimeException::class, $form);
})->with([
    'an entrypoint' => ['entrypoint:%PACKAGE%/dist/utils/index.js', 'the "entrypoint:" form'],
    'an array' => [['version' => '^1.0.0', 'package' => 'sortablejs'], 'the array form'],
]);

it('ends with one error naming the cause and the repair when a library cannot be resolved or downloaded, keeping the files it wrote', function (string $step, Throwable $failure): void {
    $tester = $this->installCommand(...[$this->project], ...['packages' => ($this->packages)(), $step => $failure]);

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(mb_substr_count(($this->display)($tester), $failure->getMessage()))->toBe(1)
        ->and(($this->display)($tester))->toContain('run sylament:install again')
        ->and(file_get_contents("{$this->project}/assets/sylament.js"))->toBe("import './stimulus_bootstrap.js';\n")
        ->and(require "{$this->project}/importmap.php")->toHaveKey('sylament');
})->with([
    'a resolution' => ['resolveFailure', new TransportException('Failed to connect to data.jsdelivr.com port 443 after 3 ms: Could not connect to server.')],
    'a download' => ['downloadFailure', new AssetMapperRuntimeException('Error 404 downloading packages from jsDelivr for "filepond". Check your package names.')],
]);

it("ends with one error naming the cause and the repair when declaring the entrypoint fails to download the import map's packages", function (): void {
    file_put_contents("{$this->project}/importmap.php", str_replace('];', "    'sortablejs' => [\n        'version' => '1.15.7',\n    ],\n];", $this->importmap));
    $failure = new TransportException('Failed to connect to cdn.jsdelivr.net port 443 after 3 ms: Could not connect to server.');

    $tester = $this->installCommand($this->project, downloadFailure: $failure);

    expect($tester->execute([]))->toBe(Command::FAILURE)
        ->and(mb_substr_count(($this->display)($tester), $failure->getMessage()))->toBe(1)
        ->and(($this->display)($tester))->toContain('run sylament:install again')
        ->and(file_get_contents("{$this->project}/assets/sylament.js"))->toBe("import './stimulus_bootstrap.js';\n")
        ->and("{$this->project}/config/routes/sylament_panels.yaml")->not->toBeFile();
});

it("refuses a package.json whose symfony section, or a part of it, is no object, naming it", function (mixed $symfony, string $part): void {
    new Filesystem()->dumpFile("{$this->project}/vendor/sylament/support/assets/package.json", json_encode(['name' => '@sylament/support', 'symfony' => $symfony], JSON_THROW_ON_ERROR));

    expect(fn(): int => $this->installCommand($this->project, packages: ['sylament/support'])->execute([]))->toThrow(RuntimeException::class, $part);
})->with([
    'the section' => ['@sylament/support', 'declares a "symfony" that is no object'],
    'its importmap' => [['importmap' => '@sylament/support'], 'declares a "symfony.importmap" that is no object'],
    'its controllers' => [['controllers' => 'modal'], 'declares a "symfony.controllers" that is no object'],
    "a controller's autoimport" => [['controllers' => ['modal' => ['enabled' => true, 'autoimport' => 'styles/index.css']]], 'declares the "modal" controller with an "autoimport" that is no object'],
]);

it('is registered as sylament:install', function (): void {
    expect($this::getContainer()->get('console.command_loader')->get('sylament:install')->getCommand())->toBeInstanceOf(InstallCommand::class);
});

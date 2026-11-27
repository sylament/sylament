<?php

declare(strict_types=1);

use App\Panels\JournalPanelProvider;
use Sylament\Panels\Commands\InstallCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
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

    $this->display = static fn (CommandTester $tester): string => (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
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
        ->and(require "{$this->project}/importmap.php")->toBe([
            'app' => ['path' => './assets/app.js', 'entrypoint' => true],
            '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
            'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true],
        ])
        ->and(Yaml::parseFile("{$this->project}/config/routes/sylament_panels.yaml"))->toBe(['sylament_panels' => ['resource' => 'sylament_panels.route_loader', 'type' => 'service']])
        ->and(($this->display)($tester))->toContain('importmap.php was regenerated')
        ->not->toContain('ux_live_component')
        ->not->toContain('controllers.json');
});

it('changes nothing on a second run, leaving an import map that declares the entry as it is written', function (): void {
    $this->installCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true], ['interactive' => false]);
    new Filesystem()->appendToFile("{$this->project}/importmap.php", "// kept as written\n");
    $before = ($this->files)();

    $tester = $this->installCommand($this->project, panelRegistry: new PanelRegistry([]));

    expect($tester->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($before)
        ->and(($this->display)($tester))->not->toContain('regenerated');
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

it('warns when no live-component route is loaded', function (): void {
    $tester = $this->installCommand($this->project, router: new Router(new ClosureLoader(), static fn (): RouteCollection => new RouteCollection()));

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('ux_live_component');
});

it("warns when the application's controllers.json still imports Sylament's stylesheet", function (): void {
    file_put_contents("{$this->project}/assets/controllers.json", json_encode(['controllers' => ['@sylament/support' => ['core' => ['enabled' => true, 'fetch' => 'eager', 'autoimport' => ['@sylament/support/styles/index.css' => true]]]], 'entrypoints' => []]));

    $tester = $this->installCommand($this->project);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('assets/controllers.json')
        ->toContain('@sylament/support/styles/index.css');
});

it('fails naming controllers.json when it holds no valid JSON', function (): void {
    file_put_contents("{$this->project}/assets/controllers.json", '{"controllers": ');

    expect(fn (): int => $this->installCommand($this->project)->execute([]))->toThrow(RuntimeException::class, 'assets/controllers.json is no valid JSON');
});

it("reads an empty controllers.json as one that imports nothing", function (): void {
    file_put_contents("{$this->project}/assets/controllers.json", '');

    $tester = $this->installCommand($this->project);

    expect($tester->execute([]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->not->toContain('controllers.json');
});

it('creates a panel provider under the id it is given, its first letter lowercased, the default panel when the application has none', function (string $answer, string $id, string $class, bool $first): void {
    $tester = $this->installCommand($this->project, panelRegistry: $first ? new PanelRegistry([]) : null);
    $tester->setInputs([$answer]);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS);

    require_once "{$this->project}/src/Panels/{$class}.php";
    $provider = 'App\\Panels\\' . $class;
    $panel = new $provider()->panel(Panel::make());

    expect($panel->getId())->toBe($id)
        ->and($panel->getPath())->toBe($id)
        ->and($panel->isDefault())->toBe($first);
})->with([
    'the first panel' => ['billing', 'billing', 'BillingPanelProvider', true],
    'a panel beside others' => ['back-office', 'back-office', 'BackOfficePanelProvider', false],
    'a capitalised answer' => ['Reports', 'reports', 'ReportsPanelProvider', false],
]);

it('asks for the panel id again after an answer that is no id', function (): void {
    $tester = $this->installCommand($this->project);
    $tester->setInputs(['9-lives', 'ledger']);

    expect($tester->execute(['--panels' => true]))->toBe(Command::SUCCESS)
        ->and(($this->display)($tester))->toContain('The ID must start with a letter')
        ->and(file_exists("{$this->project}/src/Panels/LedgerPanelProvider.php"))->toBeTrue();
});

it('refuses an id another provider already registers, before it writes the provider', function (): void {
    expect(fn (): int => $this->installCommand($this->project)->execute(['--panels' => true], ['interactive' => false]))->toThrow(RuntimeException::class, 'already registers a panel under the ID "admin"')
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
    $filesystem->dumpFile("{$this->project}/importmap.php", str_replace("'entrypoint' => true],\n];", "],\n];", $installed['importmap.php']));

    $edited = ($this->files)();

    expect(require "{$this->project}/importmap.php")->toMatchArray(['sylament' => ['path' => './assets/sylament.js']])
        ->and($this->installCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($edited)
        ->and($this->installCommand($this->project, panelRegistry: new PanelRegistry([]))->execute(['--panels' => true, '--force' => true], ['interactive' => false]))->toBe(Command::SUCCESS)
        ->and(($this->files)())->toBe($installed);
});

it('is registered as sylament:install', function (): void {
    expect($this::getContainer()->get('console.command_loader')->get('sylament:install')->getCommand())->toBeInstanceOf(InstallCommand::class);
});

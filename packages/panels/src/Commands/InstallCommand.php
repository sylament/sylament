<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use LogicException;
use RuntimeException;
use Sylament\Panels\PanelRegistry;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\PackageRequireOptions;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

use function Symfony\Component\String\u;

/**
 * @internal
 */
#[AsCommand(name: 'sylament:install', description: 'Install Sylament')]
class InstallCommand extends Command
{
    private const string ENTRYPOINT = 'sylament';

    public function __construct(
        private readonly string $projectDirectory,
        private readonly ImportMapManager $importMapManager,
        private readonly ImportMapConfigReader $importMapConfigReader,
        private readonly RouterInterface $router,
        private readonly PanelRegistry $panelRegistry,
    ) {
        parent::__construct();
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Create the first panel')]
        bool $panels = false,
        #[Option('Check the base template of an application that renders Sylament outside of panels')]
        bool $scaffold = false,
        #[Option('Overwrite the contents of the files if they already exist', shortcut: 'F')]
        bool $force = false,
    ): int {
        $missing = $this->findMissingStimulusSetup();

        if ($missing !== []) {
            foreach ($missing as $piece) {
                $io->error("{$piece} is missing. Install StimulusBundle's recipe, which creates it (`composer recipes:install symfony/stimulus-bundle --force`), then run this command again: without it, panel pages render with no controller running.");
            }

            return self::FAILURE;
        }

        $this->writeFile($io, 'assets/sylament.js', "import './stimulus_bootstrap.js';\n", $force);
        $this->requireEntrypoint($io, $force);
        $this->writeFile($io, 'config/routes/sylament_panels.yaml', "sylament_panels:\n    resource: sylament_panels.route_loader\n    type: service\n", $force);
        $this->checkLiveComponentRoute($io);
        $this->checkStylesheetAutoimport($io);
        $this->installAdminPanel($io, $panels, $force);
        $this->installScaffolding($io, $scaffold);

        return self::SUCCESS;
    }

    public function generatePanel(SymfonyStyle $io, ?string $id = null, string $defaultId = '', bool $isForced = false): void
    {
        $id ??= $io->ask(
            question: "What is the panel's ID?",
            default: ($defaultId !== '') ? $defaultId : null,
            validator: static function (mixed $value): string {
                if ((! is_string($value)) || (preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $value) !== 1)) {
                    throw new RuntimeException('The ID must start with a letter, followed by letters, digits, dashes and underscores only.');
                }

                return $value;
            },
        );

        if (! is_string($id)) {
            throw new LogicException('The panel ID question answered with no string.');
        }

        $class = u($id)->camel()->title()->append('PanelProvider')->toString();

        $this->writeFile($io, "src/Panels/{$class}.php", strtr($this->read(dirname(__DIR__, 2) . '/stubs/PanelProvider.stub'), [
            '{{ namespace }}' => 'App\\Panels',
            '{{ class }}' => $class,
            '{{ id }}' => $id,
            '{{ default }}' => $this->panelRegistry->all() === [] ? "\n            ->default()" : '',
        ]), $isForced);
    }

    protected function installAdminPanel(SymfonyStyle $io, bool $panels, bool $force): void
    {
        if (! $panels) {
            return;
        }

        $this->generatePanel($io, defaultId: 'admin', isForced: $force);
    }

    protected function installScaffolding(SymfonyStyle $io, bool $scaffold): void
    {
        if (! $scaffold) {
            return;
        }

        $path = $this->path('templates/base.html.twig');

        if (is_file($path) && str_contains($this->read($path), 'sylament_styles(')) {
            return;
        }

        $io->note("Add {{ sylament_styles() }} to the <head> of templates/base.html.twig, before your own stylesheets, so Sylament's stylesheet loads first and yours override it.");
    }

    protected function writeFile(SymfonyStyle $io, string $relativePath, string $contents, bool $force): void
    {
        $path = $this->path($relativePath);

        if ((! $force) && file_exists($path)) {
            $io->writeln("Skipped {$relativePath}: it already exists.");

            return;
        }

        if ((! is_dir(dirname($path))) && (! mkdir(dirname($path), recursive: true)) && (! is_dir(dirname($path)))) {
            throw new RuntimeException(sprintf('Could not create the directory of %s.', $relativePath));
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException(sprintf('Could not write %s.', $relativePath));
        }

        $io->writeln("Created {$relativePath}.");
    }

    /**
     * @return list<string>
     */
    private function findMissingStimulusSetup(): array
    {
        $missing = [];

        if (! is_file($this->path('assets/stimulus_bootstrap.js'))) {
            $missing[] = 'assets/stimulus_bootstrap.js';
        }

        if (! $this->importMapConfigReader->getEntries()->has('@symfony/stimulus-bundle')) {
            $missing[] = 'The @symfony/stimulus-bundle entry of importmap.php';
        }

        return $missing;
    }

    private function requireEntrypoint(SymfonyStyle $io, bool $force): void
    {
        if ((! $force) && $this->importMapConfigReader->getEntries()->has(self::ENTRYPOINT)) {
            $io->writeln('Skipped the "' . self::ENTRYPOINT . '" entrypoint: importmap.php already declares it.');

            return;
        }

        $this->importMapManager->require([new PackageRequireOptions(self::ENTRYPOINT, path: './assets/sylament.js', entrypoint: true)]);

        $io->writeln('Declared the "' . self::ENTRYPOINT . '" entrypoint: importmap.php was regenerated as `importmap:require` writes it, and any package it lists that was not downloaded yet was downloaded.');
    }

    private function checkLiveComponentRoute(SymfonyStyle $io): void
    {
        if ($this->router->getRouteCollection()->get('ux_live_component') instanceof Route) {
            return;
        }

        $io->warning("No ux_live_component route is loaded, so no panel page can make a live request. Install UX LiveComponent's recipe, which creates config/routes/ux_live_component.yaml (`composer recipes:install symfony/ux-live-component --force`).");
    }

    private function checkStylesheetAutoimport(SymfonyStyle $io): void
    {
        $path = $this->path('assets/controllers.json');

        if (! is_file($path)) {
            return;
        }

        $contents = $this->read($path);

        if (mb_trim($contents) === '') {
            return;
        }

        $controllers = json_decode($contents, associative: true, flags: JSON_THROW_ON_ERROR);

        foreach ((is_array($controllers) && is_array($controllers['controllers'] ?? null)) ? $controllers['controllers'] : [] as $package) {
            foreach (is_array($package) ? $package : [] as $controller) {
                if (is_array($controller) && is_array($controller['autoimport'] ?? null) && (($controller['autoimport']['@sylament/support/styles/index.css'] ?? false) === true)) {
                    $io->warning('assets/controllers.json still autoimports @sylament/support/styles/index.css. Remove that line: sylament_styles() links the stylesheet, so the autoimport loads it a second time, out of order.');

                    return;
                }
            }
        }
    }

    private function read(string $path): string
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(sprintf('Could not read %s.', $path));
        }

        return $contents;
    }

    private function path(string $relativePath): string
    {
        return $this->projectDirectory . '/' . $relativePath;
    }
}

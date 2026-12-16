<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use JsonException;
use LogicException;
use RuntimeException;
use stdClass;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\StimulusSetupCheck;
use Sylament\Support\Commands\InstalledPackageReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\PackageRequireOptions;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

use function Symfony\Component\String\u;

/**
 * @internal
 */
#[AsCommand(name: 'sylament:install', description: 'Install Sylament')]
class InstallCommand extends Command
{
    private const string ENTRYPOINT = 'sylament';

    /**
     * The packages outside `sylament/*` whose `assets/package.json` the command synchronizes too.
     */
    private const array UX_PACKAGES = ['symfony/stimulus-bundle', 'symfony/ux-live-component'];

    private const string PATH_PREFIX = 'path:';

    /**
     * The directories the default panel discovers components in, lowercased.
     */
    private const array DEFAULT_PANEL_DIRECTORIES = ['resources', 'pages'];

    public function __construct(
        private readonly string $projectDirectory,
        private readonly ImportMapManager $importMapManager,
        private readonly ImportMapConfigReader $importMapConfigReader,
        private readonly PanelRegistry $panelRegistry,
        private readonly InstalledPackageReader $installedPackageReader,
        private readonly CheckRunner $checkRunner,
        private readonly StimulusSetupCheck $stimulusSetupCheck,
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
        if (Finding::hasError($this->checkRunner->run($io, [$this->stimulusSetupCheck]))) {
            return self::FAILURE;
        }

        $this->writeFile($io, 'assets/sylament.js', "import './stimulus_bootstrap.js';\n", $force);

        if (! $this->requireEntrypoint($io, $force)) {
            return self::FAILURE;
        }

        $this->writeFile($io, 'config/routes/sylament_panels.yaml', "sylament_panels:\n    resource: sylament_panels.route_loader\n    type: service\n", $force);

        if (! $this->synchronizePackages($io)) {
            return self::FAILURE;
        }

        $this->installAdminPanel($io, $panels, $force);
        $this->installScaffolding($io, $scaffold);

        return Finding::hasError($this->checkRunner->run($io)) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @throws RuntimeException when another provider already registers a panel under the ID, when a panel beside the
     *                          default one takes an ID whose directory sits inside the default panel's, or, with
     *                          `$failIfExists` and no `$isForced`, when the provider file exists
     */
    public function generatePanel(SymfonyStyle $io, ?string $id = null, string $defaultId = '', bool $isForced = false, bool $failIfExists = false): void
    {
        $id = lcfirst($this->validatePanelId($id ?? $io->ask(
            question: "What is the panel's ID?",
            default: ($defaultId !== '') ? $defaultId : null,
            validator: $this->validatePanelId(...),
        )));

        $studly = $this->studly($id);
        $class = "{$studly}PanelProvider";
        $relativePath = "src/Panels/{$class}.php";
        $panels = $this->panelRegistry->all();

        if (isset($panels[$id]) && (! file_exists($this->path($relativePath)))) {
            throw new RuntimeException(sprintf('A provider other than %s already registers a panel under the ID "%s": pick another ID, since two panels under one ID fail when the application boots.', $relativePath, $id));
        }

        if ($failIfExists && (! $isForced) && file_exists($this->path($relativePath))) {
            throw new RuntimeException("{$relativePath} already exists: run the command again with --force to overwrite it.");
        }

        $isDefault = $this->isDefaultPanel($id);
        $components = $isDefault ? '' : $studly;

        $this->writeFile($io, $relativePath, strtr($this->read(dirname(__DIR__, 2) . '/stubs/PanelProvider.stub'), [
            '{{ namespace }}' => 'App\\Panels',
            '{{ class }}' => $class,
            '{{ id }}' => $id,
            '{{ default }}' => $isDefault ? "\n            ->default()" : '',
            '{{ components_directory }}' => ($components === '') ? '' : "{$components}/",
            '{{ components_namespace }}' => ($components === '') ? '' : "{$components}\\",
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

        $exists = file_exists($path);

        if ((! $force) && $exists) {
            $io->writeln("Skipped {$relativePath}: it already exists.");

            return;
        }

        if ((! is_dir(dirname($path))) && (! mkdir(dirname($path), recursive: true)) && (! is_dir(dirname($path)))) {
            throw new RuntimeException(sprintf('Could not create the directory of %s.', $relativePath));
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException(sprintf('Could not write %s.', $relativePath));
        }

        $io->writeln($exists ? "Overwrote {$relativePath}." : "Created {$relativePath}.");
    }

    private function validatePanelId(mixed $value): string
    {
        if ((! is_string($value)) || (preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*\z/', $value) !== 1)) {
            throw new RuntimeException('The ID must start with a letter, followed by letters, digits, dashes and underscores only.');
        }

        $studly = $this->studly(lcfirst($value));

        if (in_array(mb_strtolower($studly), self::DEFAULT_PANEL_DIRECTORIES, true) && (! $this->isDefaultPanel(lcfirst($value)))) {
            throw new RuntimeException(sprintf('A panel beside the default one cannot take the ID "%s": its directory src/Sylament/%s would sit inside the one the default panel discovers, so its classes would list in both panels. Pick another ID.', $value, $studly));
        }

        return $value;
    }

    private function studly(string $id): string
    {
        return u($id)->camel()->title()->toString();
    }

    /**
     * Whether the panel under the ID is the default one: no other registered panel is.
     */
    private function isDefaultPanel(string $id): bool
    {
        return array_filter($this->panelRegistry->all(), static fn(Panel $panel, string $panelId): bool => ($panelId !== $id) && $panel->isDefault(), ARRAY_FILTER_USE_BOTH) === [];
    }

    /**
     * Flex's sync of each installed package's `symfony` section, for an application without Flex.
     *
     * @return bool false when a library could not be resolved or downloaded, which it reports
     */
    private function synchronizePackages(SymfonyStyle $io): bool
    {
        $declarations = ['sylament' => [], 'ux' => []];
        $controllers = [];

        foreach ($this->findSynchronizedPackages() as $package => $assetsDirectory) {
            $symfony = $this->readSymfonyConfig("{$assetsDirectory}/package.json");
            $kind = in_array($package, self::UX_PACKAGES, true) ? 'ux' : 'sylament';

            foreach ($symfony['importmap'] as $importName => $declaration) {
                $declaration = str_replace('%PACKAGE%', $assetsDirectory, $declaration);
                $previous = $declarations[$kind][$importName] ?? null;

                if (($previous !== null) && ($previous['declaration'] !== $declaration)) {
                    throw new RuntimeException(sprintf('%s declares "%s" at "%s" and %s at "%s", so the command cannot tell which range to require: %s.', $package, $importName, $declaration, $previous['package'], $previous['declaration'], ($kind === 'ux') ? 'update symfony/stimulus-bundle and symfony/ux-live-component to one release' : 'the two packages must declare one range'));
                }

                $declarations[$kind][$importName] = ['package' => $package, 'declaration' => $declaration];
            }

            if ($symfony['controllers'] !== []) {
                $controllers["@{$package}"] = $symfony['controllers'];
            }
        }

        $entries = $this->importMapConfigReader->getEntries();
        $requires = [];

        foreach ([...$declarations['sylament'], ...$declarations['ux']] as $importName => ['declaration' => $declaration]) {
            if (str_starts_with($declaration, self::PATH_PREFIX)) {
                if (! $entries->has($importName)) {
                    $requires[] = new PackageRequireOptions($importName, path: mb_substr($declaration, mb_strlen(self::PATH_PREFIX)));
                }
            } elseif (! $entries->has($importName)) {
                $requires[] = new PackageRequireOptions($importName, versionConstraint: $declaration);
            } elseif (($specifier = $entries->get($importName)->packageModuleSpecifier) !== null) {
                $requires[] = new PackageRequireOptions($specifier, versionConstraint: $declaration, importName: $importName, entrypoint: $entries->get($importName)->isEntrypoint, useEsm: $entries->get($importName)->useEsm);
            }
        }

        if ($requires !== []) {
            if (! $this->requirePackages($io, $requires, "The installed packages' JavaScript could not be added to importmap.php")) {
                return false;
            }

            $io->writeln(sprintf('Required in importmap.php, as `importmap:require` writes it: %s.', implode(', ', array_map(static fn(PackageRequireOptions $options): string => ($options->path === null) ? "{$options->importName}@{$options->versionConstraint}" : $options->importName, $requires))));
        }

        $this->addMissingControllers($io, $controllers);

        return true;
    }

    /**
     * `ImportMapManager::require()`, reporting a library that could not be resolved or downloaded as one error.
     *
     * @param list<PackageRequireOptions> $requires
     *
     * @return bool false when the require failed, which it reports
     */
    private function requirePackages(SymfonyStyle $io, array $requires, string $subject): bool
    {
        try {
            $this->importMapManager->require($requires);
        } catch (RuntimeException|LogicException $exception) {
            $io->error([
                "{$subject}: {$exception->getMessage()}",
                'Every file written before this step stays, and a failed download leaves importmap.php naming a package assets/vendor lacks: fix the cause, then run sylament:install again.',
            ]);

            return false;
        }

        return true;
    }

    /**
     * @return array<string, string> each package's name => the real path of its `assets` directory
     */
    private function findSynchronizedPackages(): array
    {
        $packages = [];

        foreach ($this->installedPackageReader->getInstalledPackages() as $package) {
            if ((! str_starts_with($package, 'sylament/')) && (! in_array($package, self::UX_PACKAGES, true))) {
                continue;
            }

            $installPath = $this->installedPackageReader->getInstallPath($package);
            $assetsDirectory = ($installPath === null) ? false : realpath("{$installPath}/assets");

            if (($assetsDirectory !== false) && is_file("{$assetsDirectory}/package.json")) {
                $packages[$package] = $assetsDirectory;
            }
        }

        return $packages;
    }

    /**
     * @return array{importmap: array<string, string>, controllers: array<string, array{enabled: bool, fetch: string, autoimport?: array<string, bool>}>}
     */
    private function readSymfonyConfig(string $path): array
    {
        try {
            $package = json_decode($this->read($path), associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new RuntimeException(sprintf('%s is no valid JSON (%s).', $path, $jsonException->getMessage()), previous: $jsonException);
        }

        $symfony = is_array($package) ? $this->readArray($path, $package, 'symfony', 'a "symfony"') : [];
        $importmap = [];
        $controllers = [];

        foreach ($this->readArray($path, $symfony, 'importmap', 'a "symfony.importmap"') as $name => $declaration) {
            if (is_array($declaration)) {
                throw new RuntimeException(sprintf('%s declares "%s" in the array form, which this command does not synchronize: declare a version range or a "path:" entry.', $path, $name));
            }

            if ((! is_string($name)) || (! is_string($declaration))) {
                throw new RuntimeException(sprintf('%s declares an importmap entry that is not a name and a string.', $path));
            }

            if (str_starts_with($declaration, 'entrypoint:')) {
                throw new RuntimeException(sprintf('%s declares "%s" in the "entrypoint:" form, which this command does not synchronize: declare a version range or a "path:" entry.', $path, $name));
            }

            $importmap[$name] = $declaration;
        }

        foreach ($this->readArray($path, $symfony, 'controllers', 'a "symfony.controllers"') as $name => $controller) {
            if ((! is_string($name)) || (! is_array($controller)) || (! is_bool($controller['enabled'] ?? null))) {
                throw new RuntimeException(sprintf('%s declares a controller without a boolean "enabled".', $path));
            }

            $fetch = $controller['fetch'] ?? 'eager';

            if (! is_string($fetch)) {
                throw new RuntimeException(sprintf('%s declares the "%s" controller with a "fetch" that is not a string.', $path, $name));
            }

            $config = ['enabled' => $controller['enabled'], 'fetch' => $fetch];

            if (isset($controller['autoimport'])) {
                $config['autoimport'] = [];

                foreach ($this->readArray($path, $controller, 'autoimport', "the \"{$name}\" controller with an \"autoimport\"") as $autoimport => $enabled) {
                    if ((! is_string($autoimport)) || (! is_bool($enabled))) {
                        throw new RuntimeException(sprintf('%s declares an autoimport of the "%s" controller that is not a path and a boolean.', $path, $name));
                    }

                    $config['autoimport'][$autoimport] = $enabled;
                }
            }

            $controllers[$name] = $config;
        }

        return ['importmap' => $importmap, 'controllers' => $controllers];
    }

    /**
     * The array under the key, empty when the key is missing.
     *
     * @param array<mixed> $parent
     *
     * @return array<mixed>
     */
    private function readArray(string $path, array $parent, string $key, string $description): array
    {
        $value = $parent[$key] ?? [];

        if (! is_array($value)) {
            throw new RuntimeException(sprintf('%s declares %s that is no object.', $path, $description));
        }

        return $value;
    }

    /**
     * @param array<string, array<string, array{enabled: bool, fetch: string, autoimport?: array<string, bool>}>> $declared
     */
    private function addMissingControllers(SymfonyStyle $io, array $declared): void
    {
        if ($declared === []) {
            return;
        }

        $path = $this->path('assets/controllers.json');

        if (! is_file($path)) {
            return;
        }

        $contents = $this->read($path);

        try {
            $config = (mb_trim($contents) === '') ? new stdClass() : json_decode($contents, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new RuntimeException(sprintf('assets/controllers.json is no valid JSON (%s), so the command cannot add the missing controllers: fix the file, then run this command again.', $jsonException->getMessage()), previous: $jsonException);
        }

        if (! $config instanceof stdClass) {
            throw new RuntimeException('assets/controllers.json holds no object, so the command cannot add the missing controllers: fix the file, then run this command again.');
        }

        $existing = $this->readObject($config, 'controllers');
        $added = [];

        foreach ($declared as $package => $controllers) {
            $current = $this->readObject($existing, $package);

            foreach ($controllers as $name => $controller) {
                if (! property_exists($current, $name)) {
                    $current->{$name} = (object) [...$controller, ...(isset($controller['autoimport']) ? ['autoimport' => (object) $controller['autoimport']] : [])];
                    $added[] = "{$package}/{$name}";
                }
            }
        }

        if ($added === []) {
            return;
        }

        if (file_put_contents($path, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n") === false) {
            throw new RuntimeException('Could not write assets/controllers.json.');
        }

        $io->writeln(sprintf('Added to assets/controllers.json: %s.', implode(', ', $added)));
    }

    /**
     * The object under the key, set to an empty one when the key is missing or holds an empty list.
     */
    private function readObject(stdClass $parent, string $key): stdClass
    {
        $value = $parent->{$key} ?? [];

        if ($value === []) {
            $value = new stdClass();
            $parent->{$key} = $value;
        }

        if (! $value instanceof stdClass) {
            throw new RuntimeException(sprintf('assets/controllers.json holds no object under "%s", so the command cannot add the missing controllers: fix the file, then run this command again.', $key));
        }

        return $value;
    }

    /**
     * @return bool false when a package the import map lists could not be downloaded, which it reports
     */
    private function requireEntrypoint(SymfonyStyle $io, bool $force): bool
    {
        $entries = $this->importMapConfigReader->getEntries();

        if ((! $force) && $entries->has(self::ENTRYPOINT) && $entries->get(self::ENTRYPOINT)->isEntrypoint) {
            $io->writeln('Skipped the "' . self::ENTRYPOINT . '" entrypoint: importmap.php already declares it.');

            return true;
        }

        if (! $this->requirePackages($io, [new PackageRequireOptions(self::ENTRYPOINT, path: './assets/sylament.js', entrypoint: true)], 'Declaring the "' . self::ENTRYPOINT . '" entrypoint in importmap.php failed')) {
            return false;
        }

        $io->writeln('Declared the "' . self::ENTRYPOINT . '" entrypoint: importmap.php was regenerated as `importmap:require` writes it, and any package it lists that was not downloaded yet was downloaded.');

        return true;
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

<?php

declare(strict_types=1);

namespace Sylament\Support\Commands;

use JsonException;
use LogicException;
use RuntimeException;
use stdClass;
use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\StimulusSetupCheck;
use Sylament\Support\Commands\Concerns\CanWriteProjectFiles;
use Sylament\Support\Commands\Contracts\InstallsPanels;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\PackageRequireOptions;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @internal
 */
#[AsCommand(name: 'sylament:install', description: 'Install Sylament')]
class InstallCommand extends Command
{
    use CanWriteProjectFiles;

    /**
     * The packages outside `sylament/*` whose `assets/package.json` the command synchronizes too.
     */
    private const array UX_PACKAGES = ['symfony/stimulus-bundle', 'symfony/ux-live-component'];

    private const string PATH_PREFIX = 'path:';

    public function __construct(
        private readonly string $projectDirectory,
        private readonly ImportMapManager $importMapManager,
        private readonly ImportMapConfigReader $importMapConfigReader,
        private readonly InstalledPackageReader $installedPackageReader,
        private readonly CheckRunner $checkRunner,
        private readonly StimulusSetupCheck $stimulusSetupCheck,
        private readonly ?InstallsPanels $panelInstaller = null,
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
        if ($panels) {
            $this->getPanelInstaller();
        }

        if (Finding::hasError($this->checkRunner->run($io, [$this->stimulusSetupCheck]))) {
            return self::FAILURE;
        }

        if (! $this->synchronizePackages($io)) {
            return self::FAILURE;
        }

        if (! $this->installAdminPanel($io, $panels, $force)) {
            return self::FAILURE;
        }

        $this->installScaffolding($io, $scaffold);

        return Finding::hasError($this->checkRunner->run($io)) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return bool false when a step failed, which it reports
     */
    protected function installAdminPanel(SymfonyStyle $io, bool $panels, bool $force): bool
    {
        if (! $panels) {
            return true;
        }

        return $this->getPanelInstaller()->installPanels($io, $force);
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

    protected function getProjectDirectory(): string
    {
        return $this->projectDirectory;
    }

    protected function getImportMapManager(): ImportMapManager
    {
        return $this->importMapManager;
    }

    /**
     * @throws LogicException when `sylament/panels` is not installed, since it installs the panel
     */
    private function getPanelInstaller(): InstallsPanels
    {
        return $this->panelInstaller ?? throw new LogicException('--panels installs a panel, which needs sylament/panels: run composer require sylament/panels, then run sylament:install --panels again.');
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
}

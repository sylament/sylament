<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Closure;
use JsonException;
use RuntimeException;
use Sylament\Panels\Commands\InstalledPackageReader;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapEntries;
use Symfony\Component\AssetMapper\ImportMap\ImportMapEntry;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Throwable;

/**
 * The sources one run of the checks reads, each read once, so a source that fails is reported once.
 *
 * @internal
 */
final class CheckContext
{
    /**
     * @var array<string, Panel>|null
     */
    private ?array $panels = null;

    private ?RouteCollection $routes = null;

    private ?ImportMapEntries $importMapEntries = null;

    /**
     * @var array<string, InstalledPackage>|null
     */
    private ?array $packages = null;

    /**
     * @var array{controllers: array<string, array<string, array<mixed>>>}|false|null
     */
    private array|false|null $controllers = null;

    /**
     * @var array<string, array{controllers: array<string, array<mixed>>, importmap: array<mixed>}|null>
     */
    private array $symfonySections = [];

    /**
     * @var array<string, string> each failed source => its subject
     */
    private array $failures = [];

    /**
     * @var array<string, SourceUnavailable> each package whose `assets/package.json` failed => its failure
     */
    private array $unreadableSections = [];

    /**
     * @param array<string, string> $bundles the `kernel.bundles` parameter: each bundle's name => its class
     */
    public function __construct(
        public readonly string $projectDirectory,
        private readonly array $bundles,
        private readonly string $environment,
        private readonly bool $isDebug,
        private readonly PanelRegistry $panelRegistry,
        private readonly ImportMapConfigReader $importMapConfigReader,
        private readonly AssetMapperRepository $assetMapperRepository,
        private readonly RouterInterface $router,
        private readonly InstalledPackageReader $installedPackageReader,
    ) {}

    /**
     * @return array<string, string> each registered bundle's name => its class
     */
    public function getBundles(): array
    {
        return $this->bundles;
    }

    public function getEnvironment(): string
    {
        return $this->environment;
    }

    public function isDebug(): bool
    {
        return $this->isDebug;
    }

    /**
     * @return array<string, Panel>
     */
    public function getPanels(): array
    {
        return $this->panels ??= $this->read('panels', 'The panels could not be built', $this->panelRegistry->all(...));
    }

    public function getRoutes(): RouteCollection
    {
        // The panels' route loader builds the panels, so a provider that throws is reported once, as the panels' failure.
        $this->getPanels();

        return $this->routes ??= $this->read('routes', 'The routes could not be loaded', $this->router->getRouteCollection(...));
    }

    public function getImportMapEntries(): ImportMapEntries
    {
        return $this->importMapEntries ??= $this->read('importmap', 'importmap.php could not be read', $this->importMapConfigReader->getEntries(...));
    }

    /**
     * Whether a local import map entry's path resolves to an asset, found as `ImportMapGenerator` finds it, without compiling it.
     */
    public function resolvesToAsset(ImportMapEntry $entry): bool
    {
        return ($this->assetMapperRepository->find($entry->path) ?? $this->assetMapperRepository->findLogicalPath($this->importMapConfigReader->convertPathToFilesystemPath($entry->path))) !== null;
    }

    /**
     * Whether a logical path resolves to an asset, found as `AssetMapper::getAsset()` finds it, without compiling it.
     */
    public function hasAsset(string $logicalPath): bool
    {
        return $this->assetMapperRepository->find($logicalPath) !== null;
    }

    /**
     * The path relative to the project directory, when it lies inside it.
     */
    public function relativePath(string $path): string
    {
        return str_starts_with($path, $this->projectDirectory . '/') ? mb_substr($path, mb_strlen($this->projectDirectory) + 1) : $path;
    }

    /**
     * @return array<string, InstalledPackage>
     */
    public function getPackages(): array
    {
        return $this->packages ??= $this->read('packages', 'The installed packages could not be read', $this->installedPackageReader->getPackages(...));
    }

    /**
     * @return array<string, array<string, array<mixed>>>|null each `@<package>` => its controllers in `assets/controllers.json`, null when the file is missing
     */
    public function getApplicationControllers(): ?array
    {
        $this->controllers ??= $this->read('controllers.json', 'assets/controllers.json could not be read', $this->readApplicationControllers(...));

        return ($this->controllers === false) ? null : $this->controllers['controllers'];
    }

    /**
     * A package whose `assets/package.json` fails is read as having no section, so every other package is still checked;
     * the failure is kept for {@see getUnreadableSections()}, which the runner reports.
     *
     * @return array{controllers: array<string, array<mixed>>, importmap: array<mixed>}|null the `symfony` section of the package's `assets/package.json`, null when it has none or could not be read
     */
    public function getSymfonySection(InstalledPackage $package): ?array
    {
        if (! array_key_exists($package->name, $this->symfonySections)) {
            try {
                $this->symfonySections[$package->name] = $this->read("package.json {$package->name}", "The assets/package.json of {$package->name} could not be read", static function () use ($package): ?array {
                    $path = $package->findPackageJson();

                    if ($path === null) {
                        return null;
                    }

                    $json = self::decode($path);
                    $symfony = $json['symfony'] ?? [];

                    if (! is_array($symfony)) {
                        throw new RuntimeException(sprintf('%s declares a "symfony" that is no object.', $path));
                    }

                    $controllers = [];

                    foreach (is_array($symfony['controllers'] ?? null) ? $symfony['controllers'] : [] as $name => $controller) {
                        if (is_string($name) && is_array($controller)) {
                            $controllers[$name] = $controller;
                        }
                    }

                    return ['controllers' => $controllers, 'importmap' => is_array($symfony['importmap'] ?? null) ? $symfony['importmap'] : []];
                }, $package->isSylament() ? Severity::Error : Severity::Warning);
            } catch (SourceUnavailable $sourceUnavailable) {
                $this->unreadableSections[$package->name] = $sourceUnavailable;
                $this->symfonySections[$package->name] = null;
            }
        }

        return $this->symfonySections[$package->name];
    }

    /**
     * @return array<string, SourceUnavailable> each package whose `assets/package.json` could not be read => its failure, a warning for a plugin
     */
    public function getUnreadableSections(): array
    {
        return $this->unreadableSections;
    }

    /**
     * @template T
     *
     * @param Closure(): T $read
     *
     * @return T
     */
    private function read(string $source, string $subject, Closure $read, Severity $severity = Severity::Error): mixed
    {
        if (isset($this->failures[$source])) {
            throw new SourceUnavailable($source, $this->failures[$source], isFirst: false, severity: $severity);
        }

        try {
            return $read();
        } catch (SourceUnavailable $sourceUnavailable) {
            throw $sourceUnavailable;
        } catch (Throwable $throwable) {
            $this->failures[$source] = $subject;

            throw new SourceUnavailable($source, $subject, isFirst: true, severity: $severity, previous: $throwable);
        }
    }

    /**
     * @return array{controllers: array<string, array<string, array<mixed>>>}|false
     */
    private function readApplicationControllers(): array|false
    {
        $path = $this->projectDirectory . '/assets/controllers.json';

        if (! is_file($path)) {
            return false;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Could not read assets/controllers.json.');
        }

        if (mb_trim($contents) === '') {
            return ['controllers' => []];
        }

        $json = self::decode($this->relativePath($path), $contents);
        $packages = $json['controllers'] ?? [];

        if (! is_array($packages)) {
            throw new RuntimeException('assets/controllers.json holds no object under "controllers".');
        }

        $controllers = [];

        foreach ($packages as $package => $declared) {
            if ((! is_string($package)) || (! is_array($declared))) {
                throw new RuntimeException(sprintf('assets/controllers.json holds no object under "%s".', $package));
            }

            foreach ($declared as $name => $controller) {
                if (is_string($name) && is_array($controller)) {
                    $controllers[$package][$name] = $controller;
                }
            }

            $controllers[$package] ??= [];
        }

        return ['controllers' => $controllers];
    }

    /**
     * @return array<mixed>
     */
    private static function decode(string $path, ?string $contents = null): array
    {
        $contents ??= file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(sprintf('Could not read %s.', $path));
        }

        try {
            $json = json_decode($contents, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new RuntimeException(sprintf('%s is no valid JSON (%s).', $path, $jsonException->getMessage()), previous: $jsonException);
        }

        if (! is_array($json)) {
            throw new RuntimeException(sprintf('%s holds no object.', $path));
        }

        return $json;
    }
}

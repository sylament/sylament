<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

use ArrayObject;
use Closure;
use LogicException;
use Sylament\Support\Checks\AppWideStylesheetAssetCheck;
use Sylament\Support\Checks\BundleRegistrationCheck;
use Sylament\Support\Checks\CatalogueFormatCheck;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Checks\ControllerRegistrationCheck;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\LiveComponentImportmapCheck;
use Sylament\Support\Checks\LiveComponentRouteCheck;
use Sylament\Support\Checks\MakerBundleCheck;
use Sylament\Support\Checks\PackageImportCheck;
use Sylament\Support\Checks\StimulusSetupCheck;
use Sylament\Support\Checks\SymfonyUxKeywordCheck;
use Sylament\Support\Checks\TranslatorCheck;
use Sylament\Support\Commands\Contracts\InstallsPanels;
use Sylament\Support\Commands\InstallCommand;
use Sylament\Support\Twig\Extension\ColorExtension;
use Symfony\Component\AssetMapper\AssetMapper;
use Symfony\Component\AssetMapper\AssetMapperCompiler;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\CompiledAssetMapperConfigReader;
use Symfony\Component\AssetMapper\Factory\MappedAssetFactory;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapEntry;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\ImportMapType;
use Symfony\Component\AssetMapper\ImportMap\PackageRequireOptions;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageDownloader;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageStorage;
use Symfony\Component\AssetMapper\ImportMap\Resolver\PackageResolverInterface;
use Symfony\Component\AssetMapper\ImportMap\Resolver\ResolvedImportMapPackage;
use Symfony\Component\AssetMapper\Path\PublicAssetsPathResolver;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

trait SupportHelpers
{
    /**
     * `sylament:install` over a project directory of the test's own, its import map read, written and mapped there,
     * never in the kernel's project directory, whose `importmap.php` is a committed fixture.
     *
     * The installed packages are `$packages`, each at `vendor/<name>` under the project, where the test writes its
     * `assets/package.json`; each one's `assets/dist` is mapped as `@<name>`, as its bundle maps it.
     * The package resolver never reaches the network: it answers each versioned name with its range's floor and an
     * empty module, appends one line per resolution (`resolve name@range …`) and per download (`download name …`) to
     * `$calls`, and throws `$resolveFailure` or `$downloadFailure` in place of the call they name.
     * `$panelInstaller` builds the panels' half over the command's import map, and `$checkRunner` the checks over its
     * import map reader, Stimulus check and router, support's checks when null.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param ArrayObject<int, string>|null $calls
     * @param (Closure(ImportMapManager, ImportMapConfigReader): InstallsPanels)|null $panelInstaller
     * @param (Closure(ImportMapConfigReader, StimulusSetupCheck, RouterInterface): CheckRunner)|null $checkRunner
     */
    protected static function installCommand(
        string $projectDirectory,
        ?RouterInterface $router = null,
        array $packages = [],
        ?ArrayObject $calls = null,
        ?Throwable $resolveFailure = null,
        ?Throwable $downloadFailure = null,
        ?Closure $panelInstaller = null,
        ?Closure $checkRunner = null,
    ): CommandTester {
        return new CommandTester(static::installCommandObject($projectDirectory, $router, $packages, $calls, $resolveFailure, $downloadFailure, $panelInstaller, $checkRunner));
    }

    /**
     * The command {@see installCommand()} tests, for a case that calls one of its methods.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param ArrayObject<int, string>|null $calls
     * @param (Closure(ImportMapManager, ImportMapConfigReader): InstallsPanels)|null $panelInstaller
     * @param (Closure(ImportMapConfigReader, StimulusSetupCheck, RouterInterface): CheckRunner)|null $checkRunner
     */
    protected static function installCommandObject(
        string $projectDirectory,
        ?RouterInterface $router = null,
        array $packages = [],
        ?ArrayObject $calls = null,
        ?Throwable $resolveFailure = null,
        ?Throwable $downloadFailure = null,
        ?Closure $panelInstaller = null,
        ?Closure $checkRunner = null,
    ): InstallCommand {
        [$importMapManager, $reader] = static::fixtureImportMap($projectDirectory, $packages, $calls, $resolveFailure, $downloadFailure);
        $router ??= static::getContainer()->get('router');

        if (! $router instanceof RouterInterface) {
            throw new LogicException('The kernel holds no router.');
        }

        $stimulusSetupCheck = new StimulusSetupCheck();
        $checkRunner ??= static fn(ImportMapConfigReader $reader, StimulusSetupCheck $stimulusSetupCheck, RouterInterface $router): CheckRunner => static::checkRunner($projectDirectory, $packages, $router, static::kernelBundles(), stimulusSetupCheck: $stimulusSetupCheck, importMapConfigReader: $reader);

        return new InstallCommand(
            projectDirectory: $projectDirectory,
            importMapManager: $importMapManager,
            importMapConfigReader: $reader,
            installedPackageReader: FixtureInstalledPackageReader::of($projectDirectory, $packages),
            checkRunner: $checkRunner($reader, $stimulusSetupCheck, $router),
            stimulusSetupCheck: $stimulusSetupCheck,
            panelInstaller: ($panelInstaller instanceof Closure) ? $panelInstaller($importMapManager, $reader) : null,
        );
    }

    /**
     * The import map of a project directory of the test's own, as {@see installCommand()} describes it: its manager and
     * the reader the manager writes through.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param ArrayObject<int, string>|null $calls
     *
     * @return array{ImportMapManager, ImportMapConfigReader}
     */
    protected static function fixtureImportMap(
        string $projectDirectory,
        array $packages = [],
        ?ArrayObject $calls = null,
        ?Throwable $resolveFailure = null,
        ?Throwable $downloadFailure = null,
    ): array {
        $storage = new RemotePackageStorage($projectDirectory . '/assets/vendor');
        $reader = new ImportMapConfigReader($projectDirectory . '/importmap.php', $storage);
        $calls ??= new ArrayObject();
        $record = static function (string $call) use ($calls): void {
            $calls->append($call);
        };
        $resolver = new readonly class ($record, $resolveFailure, $downloadFailure) implements PackageResolverInterface {
            public function __construct(
                private Closure $record,
                private ?Throwable $resolveFailure,
                private ?Throwable $downloadFailure,
            ) {}

            public function resolvePackages(array $packagesToRequire): array
            {
                ($this->record)('resolve ' . implode(' ', array_map(static fn(PackageRequireOptions $options): string => "{$options->importName}@{$options->versionConstraint}", $packagesToRequire)));

                if ($this->resolveFailure instanceof Throwable) {
                    throw $this->resolveFailure;
                }

                return array_values(array_map(static fn(PackageRequireOptions $options): ResolvedImportMapPackage => new ResolvedImportMapPackage($options, (string) preg_replace('/^[\^~]/', '', (string) $options->versionConstraint), ImportMapType::JS), $packagesToRequire));
            }

            public function downloadPackages(array $importMapEntries, ?callable $progressCallback = null): array
            {
                ($this->record)('download ' . implode(' ', array_keys($importMapEntries)));

                if ($this->downloadFailure instanceof Throwable) {
                    throw $this->downloadFailure;
                }

                return array_map(static fn(ImportMapEntry $entry): array => ['content' => "export default '{$entry->importName}@{$entry->version}';\n", 'dependencies' => [], 'extraFiles' => []], $importMapEntries);
            }
        };
        $assetMapper = new AssetMapper(
            static::fixtureAssetRepository($projectDirectory, FixtureInstalledPackageReader::of($projectDirectory, $packages)),
            new MappedAssetFactory(new PublicAssetsPathResolver(), new AssetMapperCompiler([], static fn(): never => throw new LogicException('The install command compiled an asset.')), $projectDirectory . '/assets/vendor'),
            new CompiledAssetMapperConfigReader($projectDirectory . '/public/assets'),
        );

        return [new ImportMapManager($assetMapper, $reader, new RemotePackageDownloader($storage, $reader, $resolver), $resolver), $reader];
    }

    /**
     * Support's checks over a project directory of the test's own, as its bundle wires them, with the installed packages,
     * router and kernel bundles the test hands over; `$router` defaults to the kernel's, and `$importMapConfigReader` to a
     * reader of the project's `importmap.php`, which the command under test passes to share its cache; `$checks` replaces
     * support's checks.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     * @param list<Check>|null $checks
     */
    protected static function checkRunner(
        string $projectDirectory,
        array $packages = [],
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
        ?StimulusSetupCheck $stimulusSetupCheck = null,
        ?ImportMapConfigReader $importMapConfigReader = null,
        ?array $checks = null,
    ): CheckRunner {
        $container = static::getContainer();
        $router ??= $container->get('router');
        $translator = $container->get('translator');
        $colorExtension = $container->get(ColorExtension::class);

        if ((! $router instanceof RouterInterface) || (! $translator instanceof TranslatorInterface) || (! $colorExtension instanceof ColorExtension)) {
            throw new LogicException('The kernel holds no router, translator or color extension.');
        }

        $installedPackages = FixtureInstalledPackageReader::of($projectDirectory, $packages);

        return new CheckRunner(
            checks: $checks ?? static::supportChecks($projectDirectory, $translator, $colorExtension, $stimulusSetupCheck),
            projectDirectory: $projectDirectory,
            bundles: $bundles,
            environment: $environment,
            isDebug: $isDebug,
            importMapConfigReader: $importMapConfigReader ?? new ImportMapConfigReader($projectDirectory . '/importmap.php', new RemotePackageStorage($projectDirectory . '/assets/vendor')),
            assetMapperRepository: static::fixtureAssetRepository($projectDirectory, $installedPackages),
            router: $router,
            installedPackageReader: $installedPackages,
        );
    }

    /**
     * Support's checks as its bundle wires them, over a project directory of the test's own.
     *
     * @return list<Check>
     */
    protected static function supportChecks(string $projectDirectory, TranslatorInterface $translator, ColorExtension $colorExtension, ?StimulusSetupCheck $stimulusSetupCheck = null): array
    {
        return [
            new AppWideStylesheetAssetCheck($colorExtension),
            new BundleRegistrationCheck(),
            new CatalogueFormatCheck(new ParameterBag(['translator.default_path' => "{$projectDirectory}/translations"])),
            new ControllerRegistrationCheck(),
            new LiveComponentImportmapCheck(),
            new LiveComponentRouteCheck(),
            new MakerBundleCheck(),
            new PackageImportCheck(),
            $stimulusSetupCheck ?? new StimulusSetupCheck(),
            new SymfonyUxKeywordCheck(),
            new TranslatorCheck($translator),
        ];
    }

    /**
     * A check's sources over a project directory of the test's own, as {@see checkRunner()} reads them.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     */
    protected static function checkContext(
        string $projectDirectory,
        array $packages = [],
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
    ): CheckContext {
        $router ??= static::getContainer()->get('router');

        if (! $router instanceof RouterInterface) {
            throw new LogicException('The kernel holds no router.');
        }

        $installedPackages = FixtureInstalledPackageReader::of($projectDirectory, $packages);

        return new CheckContext(
            projectDirectory: $projectDirectory,
            bundles: $bundles,
            environment: $environment,
            isDebug: $isDebug,
            importMapConfigReader: new ImportMapConfigReader($projectDirectory . '/importmap.php', new RemotePackageStorage($projectDirectory . '/assets/vendor')),
            assetMapperRepository: static::fixtureAssetRepository($projectDirectory, $installedPackages),
            router: $router,
            installedPackageReader: $installedPackages,
        );
    }

    /**
     * What one check finds over a project directory of the test's own, in the order it yields.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     *
     * @return list<Finding>
     */
    protected static function findings(
        Check $check,
        string $projectDirectory,
        array $packages = [],
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
    ): array {
        return array_values([...$check->check(static::checkContext($projectDirectory, $packages, $router, $bundles, $isDebug, $environment))]);
    }

    /**
     * A project directory of the test's own that no check finds anything in: the Stimulus setup, the `sylament` entrypoint
     * and its file, and an empty `controllers.json`.
     */
    protected static function writeCheckProject(string $projectDirectory): void
    {
        static::dumpProjectFiles($projectDirectory, [
            'importmap.php' => "<?php\n\nreturn [\n    'app' => ['path' => './assets/app.js', 'entrypoint' => true],\n    'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true],\n    '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],\n];\n",
            'assets/app.js' => "import './stimulus_bootstrap.js';\n",
            'assets/sylament.js' => "import './stimulus_bootstrap.js';\n",
            'assets/stimulus_bootstrap.js' => "import { startStimulusApp } from '@symfony/stimulus-bundle';\n\nstartStimulusApp();\n",
            'assets/controllers.json' => "{\n    \"controllers\": {},\n    \"entrypoints\": []\n}\n",
        ]);
    }

    /**
     * @param array<string, string> $files each path relative to the directory => its contents
     */
    protected static function dumpProjectFiles(string $projectDirectory, array $files): void
    {
        $filesystem = new Filesystem();

        foreach ($files as $path => $contents) {
            $filesystem->dumpFile("{$projectDirectory}/{$path}", $contents);
        }
    }

    /**
     * The `kernel.bundles` parameter, each bundle's name => its class.
     *
     * @return array<string, string>
     */
    protected static function kernelBundles(): array
    {
        $parameter = static::getContainer()->getParameter('kernel.bundles');
        $bundles = [];

        foreach (is_array($parameter) ? $parameter : [] as $name => $class) {
            if (is_string($name) && is_string($class)) {
                $bundles[$name] = $class;
            }
        }

        return $bundles;
    }

    /**
     * The asset mapper's repository over a project directory of the test's own: its `assets/`, and each installed package's `assets/dist` mapped as `@<name>`, as its bundle maps it.
     */
    protected static function fixtureAssetRepository(string $projectDirectory, FixtureInstalledPackageReader $installedPackages): AssetMapperRepository
    {
        $mappedDirectories = ['assets' => ''];

        foreach ($installedPackages->getInstalledPackages() as $package) {
            if (is_dir("{$projectDirectory}/vendor/{$package}/assets/dist")) {
                $mappedDirectories["vendor/{$package}/assets/dist"] = "@{$package}";
            }
        }

        return new AssetMapperRepository($mappedDirectories, $projectDirectory);
    }
}

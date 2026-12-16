<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use RuntimeException;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Commands\Concerns\CanWriteProjectFiles;
use Sylament\Support\Commands\Contracts\InstallsPanels;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\PackageRequireOptions;
use Symfony\Component\Console\Style\SymfonyStyle;

use function Symfony\Component\String\u;

/**
 * The panels' half of `sylament:install --panels`: the `sylament` entrypoint and its file, the panels' route import,
 * and the provider of the panel it asks for, which `make:sylament-panel` writes too.
 *
 * @internal
 */
class PanelInstaller implements InstallsPanels
{
    use CanWriteProjectFiles;

    private const string ENTRYPOINT = 'sylament';

    /**
     * The directories the default panel discovers components in, lowercased.
     */
    private const array DEFAULT_PANEL_DIRECTORIES = ['resources', 'pages'];

    public function __construct(
        private readonly string $projectDirectory,
        private readonly ImportMapManager $importMapManager,
        private readonly ImportMapConfigReader $importMapConfigReader,
        private readonly PanelRegistry $panelRegistry,
    ) {}

    public function installPanels(SymfonyStyle $io, bool $isForced): bool
    {
        $this->writeFile($io, 'assets/sylament.js', "import './stimulus_bootstrap.js';\n", $isForced);

        if (! $this->requireEntrypoint($io, $isForced)) {
            return false;
        }

        $this->writeFile($io, 'config/routes/sylament_panels.yaml', "sylament_panels:\n    resource: sylament_panels.route_loader\n    type: service\n", $isForced);

        $this->generatePanel($io, defaultId: 'admin', isForced: $isForced);

        return true;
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

    protected function getProjectDirectory(): string
    {
        return $this->projectDirectory;
    }

    protected function getImportMapManager(): ImportMapManager
    {
        return $this->importMapManager;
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
}

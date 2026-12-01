<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use ReflectionClass;
use Sylament\Panels\Commands\Concerns\HasPanel;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Commands\Concerns\CanManipulateFiles;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;

/**
 * `make:sylament-theme`, the counterpart of Filament's `make:filament-theme`: the Tailwind source of a panel's custom
 * theme, which imports support's source entry, and the lines that compile and link it.
 *
 * @internal
 */
class MakeThemeCommand extends AbstractMaker
{
    use CanManipulateFiles;
    use HasPanel;

    public function __construct(
        private readonly PanelRegistry $panelRegistry,
        private readonly InstalledPackageReader $installedPackageReader,
        private readonly string $projectDirectory,
        private readonly string $templatesDirectory,
        private readonly bool $hasTailwindBundle,
    ) {
    }

    public static function getCommandName(): string
    {
        return 'make:sylament-theme';
    }

    public static function getCommandDescription(): string
    {
        return "Create a panel's custom theme, compiled from Sylament's stylesheet sources";
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->addArgument(name: 'panel', mode: InputArgument::OPTIONAL, description: 'The ID of the panel to create the theme for');

        $this->configurePanelOption($command);
        $this->configureForceOption($command);
        $inputConfig->setArgumentAsNonInteractive('panel');
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        if (is_string($input->getArgument('panel'))) {
            $input->setOption('panel', $input->getArgument('panel'));
        }

        $this->askForPanel($input, $io);
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $argument = $input->getArgument('panel');

        if (is_string($argument)) {
            $input->setOption('panel', $argument);
        }

        $panel = $this->getPanel($input);
        $id = $panel->getId();
        $project = mb_rtrim($this->projectDirectory, '/');
        $supportPath = $this->installedPackageReader->getInstallPath('sylament/support')
            ?? throw new RuntimeCommandException('sylament/support is not installed, so the theme has no source entry to import.');

        // symfonycasts/tailwind-bundle swaps the compiled sheet into the mapped source; any other compiler needs the
        // source outside AssetMapper's paths, whose CSS compiler cannot resolve the import of a vendor file.
        $sourcePath = $this->hasTailwindBundle ? "assets/styles/{$id}-theme.css" : "tailwind/{$id}-theme.css";
        $compiledPath = "assets/styles/{$id}-theme.css";
        $absoluteSourcePath = "{$project}/{$sourcePath}";
        $directory = dirname($absoluteSourcePath);

        $this->writeFiles($generator, [
            $absoluteSourcePath => $this->renderStub(__DIR__ . '/ThemeCss.stub', [
                '{{ source_entry }}' => $this->getRelativePath(mb_rtrim($supportPath, '/') . '/assets/src/styles/index.css', $directory),
                '{{ classes }}' => $this->getRelativePath("{$project}/src", $directory),
                '{{ templates }}' => $this->getRelativePath(mb_rtrim($this->templatesDirectory, '/'), $directory),
            ]),
        ], (bool) $input->getOption('force'));

        $this->writeSuccessMessage($io);

        $provider = new ReflectionClass($this->panelRegistry->getProviderClass($id))->getFileName();

        $io->text([
            ...($this->hasTailwindBundle ? [
                "List {$sourcePath} under symfonycasts_tailwind.input_css, then build it by name, since tailwind:build compiles only the first input it is not given:",
                "    php bin/console tailwind:build {$sourcePath}",
            ] : [
                "Compile it into AssetMapper's paths with a Tailwind CLI from 4.1 on, the standalone binary or `npx @tailwindcss/cli`:",
                "    tailwindcss --input {$sourcePath} --output {$compiledPath} --minify",
            ]),
            "Then link it in place of Sylament's stylesheet, in the panel() of " . (($provider === false) ? $this->panelRegistry->getProviderClass($id) : $this->relativizePath($generator, $provider)) . ':',
            "    ->theme('styles/{$id}-theme.css')",
        ]);
    }

    protected function getPanelRegistry(): PanelRegistry
    {
        return $this->panelRegistry;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Support\Commands;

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

use function Symfony\Component\String\u;

/**
 * The maker of an application's own view component: a class that extends the package's base and its Twig template,
 * written under `templates/` at the class's namespace below the root namespace, kebab-cased.
 *
 * @internal
 */
abstract class MakeViewComponentCommand extends AbstractMaker
{
    use CanManipulateFiles;

    public function __construct(
        private readonly string $templatesDirectory,
    ) {
    }

    /**
     * The namespace the class goes in, below the application's root namespace (`Sylament\Forms\Components`).
     */
    abstract protected function getComponentNamespace(): string;

    /**
     * What the command calls its component in its argument's description (`field`).
     */
    abstract protected function getComponentKind(): string;

    /**
     * A class name the argument's description gives as its example (`RangeSlider`).
     */
    abstract protected function getNameExample(): string;

    abstract protected function getClassStubPath(): string;

    abstract protected function getTemplateStubPath(): string;

    /**
     * @return list<string> what to do next, one line each
     */
    abstract protected function getNextSteps(string $class, string $template): array;

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->addArgument(name: 'name', mode: InputArgument::REQUIRED, description: sprintf('The class name of the %s (e.g. <fg=yellow>%s</>)', $this->getComponentKind(), $this->getNameExample()));

        $this->configureForceOption($command);
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $name = $input->getArgument('name');

        if ((! is_string($name)) || (preg_match('/^[A-Za-z_]\w*(?:[\\\\\/][A-Za-z_]\w*)*\z/', $name) !== 1)) {
            throw new RuntimeCommandException(sprintf('The %s name must be a class name, optionally in a sub-namespace, such as "%s".', $this->getComponentKind(), $this->getNameExample()));
        }

        $rootNamespace = mb_rtrim($generator->getRootNamespace(), '\\');
        $class = implode('\\', [$rootNamespace, $this->getComponentNamespace(), ...array_map(ucfirst(...), preg_split('/[\\\\\/]/', $name) ?: [])]);
        $template = $this->getTemplateName($class, $rootNamespace);
        $templatePath = mb_rtrim($this->templatesDirectory, '/') . '/' . $template;
        $shortName = u($class)->afterLast('\\')->toString();

        $this->writeFiles($generator, [
            $this->getClassPath($class) => $this->renderStub($this->getClassStubPath(), [
                '{{ namespace }}' => u($class)->beforeLast('\\')->toString(),
                '{{ class }}' => $shortName,
                '{{ template }}' => $template,
            ]),
            $templatePath => $this->renderStub($this->getTemplateStubPath(), []),
        ], (bool) $input->getOption('force'));

        $this->writeSuccessMessage($io);
        $io->text($this->getNextSteps($shortName, $this->relativizePath($generator, $templatePath)));
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use RuntimeException;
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
 * `make:sylament-panel`, the counterpart of Filament's `make:filament-panel`: the provider `sylament:install --panels`
 * writes, for a panel of any ID, failing where the install command skips a provider that exists.
 *
 * @internal
 */
class MakePanelCommand extends AbstractMaker
{
    use CanManipulateFiles;

    public function __construct(
        private readonly InstallCommand $installCommand,
    ) {
    }

    public static function getCommandName(): string
    {
        return 'make:sylament-panel';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a Sylament panel provider';
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->addArgument(name: 'id', mode: InputArgument::OPTIONAL, description: 'The ID of the panel (e.g. <fg=yellow>admin</>)');

        $this->configureForceOption($command);
        $inputConfig->setArgumentAsNonInteractive('id');
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $id = $input->getArgument('id');
        $isForced = (bool) $input->getOption('force');

        try {
            $this->installCommand->generatePanel($io, is_string($id) ? $id : null, isForced: $isForced, failIfExists: ! $isForced);
        } catch (RuntimeException $runtimeException) {
            throw new RuntimeCommandException($runtimeException->getMessage(), previous: $runtimeException);
        }

        $this->writeSuccessMessage($io);
    }
}

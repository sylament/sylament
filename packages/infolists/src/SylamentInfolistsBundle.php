<?php

declare(strict_types=1);

namespace Sylament\Infolists;

use Sylament\Infolists\Commands\MakeEntryCommand;
use Sylament\Support\SylamentBundle;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;

class SylamentInfolistsBundle extends SylamentBundle
{
    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $services = $configurator->services();

        $services
            ->load(__NAMESPACE__ . '\\Components\\', __DIR__ . '/Components/{*,RepeatableEntry/*}.php')
            ->autowire()
            ->autoconfigure();

        // The `ColorManager` resolves a policy by class-string through `Container::get()`, which cannot reach a
        // private service, so both globs stay public.
        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*/*.php')
            ->autowire()
            ->public();

        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*/*/*.php')
            ->autowire()
            ->public();

        $this->loadMakers($services, $container);
    }

    /**
     * The maker extends MakerBundle's `AbstractMaker`, so it is a service only in a kernel that runs MakerBundle, which
     * a dev-only package leaves out of `prod`.
     */
    private function loadMakers(ServicesConfigurator $services, ContainerBuilder $container): void
    {
        if (! $this->hasKernelBundle($container, MakerBundle::class)) {
            return;
        }

        $services
            ->set('sylament_infolists.make_entry_command', MakeEntryCommand::class)
                ->args(['$templatesDirectory' => param('twig.default_path')])
                ->tag('maker.command');
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Schemas;

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Schemas\Commands\MakeComponentCommand;
use Sylament\Schemas\State\AssociationReader;
use Sylament\Schemas\State\PropertyAccessor;
use Sylament\Schemas\State\RecordTypeReader;
use Sylament\Schemas\State\StoredValues;
use Sylament\Schemas\Twig\Extension\SchemaExtension;
use Sylament\Support\SylamentBundle;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

class SylamentSchemasBundle extends SylamentBundle
{
    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->configureServices($configurator);
        $this->loadMakers($configurator->services(), $container);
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
            ->set('sylament_schemas.make_component_command', MakeComponentCommand::class)
                ->args(['$templatesDirectory' => param('twig.default_path')])
                ->tag('maker.command');
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->prependAssetMapper($container);
    }

    private function configureServices(ContainerConfigurator $configurator): void
    {
        $services = $configurator->services();

        $services
            ->load(__NAMESPACE__ . '\\Components\\', __DIR__ . '/Components/{*,Tabs/*,Wizard/*}.php')
            ->autowire()
            ->autoconfigure();

        // `ColorManager` resolves a policy from the service container by class-string, and a
        // private service is not reachable through `Container::get()`, so the glob stays public.
        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*.php')
            ->autowire()
            ->public();

        $services
            ->set(Schema::class)
            ->autowire()
            ->autoconfigure();

        $services
            ->set('sylament_schemas.schema_extension', SchemaExtension::class)
            ->autowire()
            ->tag('twig.extension');

        $services
            ->set('sylament_schemas.property_accessor', PropertyAccessor::class)
            ->autowire()
            ->alias(PropertyAccessor::class, 'sylament_schemas.property_accessor');

        // Not autowired: `PropertyTypeExtractorInterface` is only a service while the application's
        // `PropertyInfoBundle` is enabled, and the chained extractor it aliases reads PHPDoc
        // ahead of the mutator. Leaving the argument unset pins the reflection-only extractor.
        $services
            ->set('sylament_schemas.record_type_reader', RecordTypeReader::class)
            ->alias(RecordTypeReader::class, 'sylament_schemas.record_type_reader');

        $services
            ->set('sylament_schemas.association_reader', AssociationReader::class)
            ->args([service(ManagerRegistry::class)->nullOnInvalid(), service(PropertyAccessor::class)])
            ->alias(AssociationReader::class, 'sylament_schemas.association_reader');

        // One per request: it remembers which records the flushes computed. `onFlush` runs first, ahead of a listener that refuses it.
        $services
            ->set('sylament_schemas.stored_values', StoredValues::class)
            ->args([service(ManagerRegistry::class)->nullOnInvalid(), service('request_stack')->nullOnInvalid()])
            ->tag('doctrine.event_listener', ['event' => 'onFlush', 'priority' => 1024])
            ->tag('doctrine.event_listener', ['event' => 'postPersist'])
            ->tag('doctrine.event_listener', ['event' => 'postUpdate'])
            // After every other listener, so it sees what they left unwritten.
            ->tag('doctrine.event_listener', ['event' => 'postFlush', 'priority' => -1024])
            ->tag('kernel.event_listener', ['event' => 'kernel.view', 'method' => 'onDraw', 'priority' => 1024])
            ->tag('kernel.event_listener', ['event' => 'kernel.exception', 'method' => 'onDraw', 'priority' => 1024])
            ->tag('kernel.event_listener', ['event' => 'kernel.response', 'method' => 'evictComputed'])
            ->tag('kernel.reset', ['method' => 'reset'])
            ->alias(StoredValues::class, 'sylament_schemas.stored_values');
    }
}

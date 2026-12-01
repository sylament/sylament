<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection\Compiler;

use ReflectionClass;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
final class ResourcePass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $resources = [];
        $discoverable = [];

        foreach (array_keys($container->findTaggedServiceIds(SylamentPanelsBundle::RESOURCE_TAG)) as $id) {
            $definition = $container->findDefinition($id);

            if ($definition->isAbstract()) {
                continue;
            }

            $class = $definition->getClass() ?? $id;

            if (! is_subclass_of($class, Resource::class)) {
                continue;
            }

            $resources[$class] = new Reference($id);

            if (! new ReflectionClass($class)->isAbstract() && $class::isDiscovered()) {
                $discoverable[] = $class;
            }
        }

        if ($container->hasDefinition(DiscoverableComponents::class)) {
            sort($discoverable, SORT_STRING);

            $container->findDefinition(DiscoverableComponents::class)
                ->setArgument('$resources', $discoverable);
        }

        if ($container->hasDefinition(ResourceRegistry::class)) {
            $container->findDefinition(ResourceRegistry::class)
                ->setArgument('$resources', ServiceLocatorTagPass::register($container, $resources));
        }
    }
}

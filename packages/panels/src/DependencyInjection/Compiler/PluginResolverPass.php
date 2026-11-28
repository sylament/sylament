<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection\Compiler;

use LogicException;
use Sylament\Panels\Contracts\Plugin;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Throwable;

/**
 * @internal
 */
final class PluginResolverPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('sylament_panels.plugin_resolver')) {
            return;
        }

        $this->tagPlugins($container);

        $container->getDefinition('sylament_panels.plugin_resolver')
            ->replaceArgument('$plugins', ServiceLocatorTagPass::register($container, $this->collectPlugins($container)));

        $this->unshareDecorators($container);
        $this->refuseForeignDecorators($container);
        $this->refuseRedefinitions($container);
        $this->refuseAliases($container);
    }

    private function tagPlugins(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            $class = $definition->getClass();

            if ($class === null || $definition->isAbstract() || $definition->hasTag('container.excluded') || $definition->hasTag(SylamentPanelsBundle::PLUGIN_TAG)) {
                continue;
            }

            if (!$this->isPluginClass($class)) {
                continue;
            }

            $definition->addTag(SylamentPanelsBundle::PLUGIN_TAG)
                ->setAutowired(true);
        }
    }

    /**
     * @return array<string, Reference>
     */
    private function collectPlugins(ContainerBuilder $container): array
    {
        $plugins = [];

        foreach (array_keys($container->findTaggedServiceIds(SylamentPanelsBundle::PLUGIN_TAG, true)) as $id) {
            $definition = $container->findDefinition($id);
            $definition->setShared(false);

            $class = $definition->getClass();

            if ($class === null) {
                continue;
            }

            // A decorator registered under an id of its own shares its class with that class's own definition, which keeps the key.
            if (isset($plugins[$class]) && $id !== $class) {
                continue;
            }

            $plugins[$class] = new Reference($id);
        }

        return $plugins;
    }

    private function unshareDecorators(ContainerBuilder $container): void
    {
        foreach ($this->pluginDecorators($container) as [, $definition]) {
            $definition->setShared(false);
        }
    }

    private function refuseForeignDecorators(ContainerBuilder $container): void
    {
        foreach ($this->pluginDecorators($container) as $id => [$decorated, $definition]) {
            $original = $container->getDefinition($decorated)->getClass() ?? $decorated;
            $class = $definition->getClass() ?? $id;

            if ($this->extends($class, $original)) {
                continue;
            }

            throw new LogicException(sprintf(
                'The plugin service "%1$s" is decorated by "%2$s", whose class "%3$s" does not extend it, so %1$s::make() would return an object that is no %1$s and %1$s::get() could never find it. A plugin is replaced only by decorating it with a subclass: put #[AsDecorator(decorates: %1$s::class)] on a class that extends %1$s.',
                $decorated,
                $id,
                $class,
            ));
        }
    }

    /**
     * @return array<string, array{string, Definition}> each decorator of a plugin id, keyed by its own id, with the id it decorates
     */
    private function pluginDecorators(ContainerBuilder $container): array
    {
        $decorators = [];

        foreach ($container->getDefinitions() as $id => $definition) {
            $decorated = $definition->getDecoratedService()[0] ?? null;

            if (is_string($decorated) && $container->hasDefinition($decorated) && $container->getDefinition($decorated)->hasTag(SylamentPanelsBundle::PLUGIN_TAG)) {
                $decorators[$id] = [$decorated, $definition];
            }
        }

        return $decorators;
    }

    private function refuseRedefinitions(ContainerBuilder $container): void
    {
        foreach (array_keys($container->findTaggedServiceIds(SylamentPanelsBundle::PLUGIN_TAG)) as $id) {
            $definition = $container->getDefinition($id);
            $class = $definition->getClass();

            if ($class === null || $class === $id || $definition->getDecoratedService() !== null || !$this->isPluginClass($id)) {
                continue;
            }

            throw new LogicException(sprintf(
                'The plugin service "%1$s" is defined with the class "%2$s", so %1$s::make() never reaches "%2$s". A plugin is replaced only by decorating it: put #[AsDecorator(decorates: %1$s::class)] on "%2$s".',
                $id,
                $class,
            ));
        }
    }

    private function refuseAliases(ContainerBuilder $container): void
    {
        foreach ($container->getAliases() as $id => $alias) {
            if (!$this->isPluginClass($id)) {
                continue;
            }

            $target = (string) $alias;
            $class = $container->hasDefinition($target) ? $container->getDefinition($target)->getClass() ?? $target : $target;

            if ($class === $id) {
                throw new LogicException(sprintf(
                    'The plugin service "%1$s" is an alias of "%2$s", which defines %1$s itself: register the plugin under its class id, with $services->set(%1$s::class) or a load() glob, and give it no alias, so a decorator of %1$s is checked against the plugin it replaces.',
                    $id,
                    $target,
                ));
            }

            throw new LogicException(sprintf(
                'The plugin service "%1$s" is an alias of "%2$s", so %1$s::make() never reaches "%3$s". A plugin is replaced only by decorating it: put #[AsDecorator(decorates: %1$s::class)] on "%3$s".',
                $id,
                $target,
                $class,
            ));
        }
    }

    private function isPluginClass(string $class): bool
    {
        try {
            return is_subclass_of($class, Plugin::class);
        } catch (Throwable) {
            return false;
        }
    }

    private function extends(string $class, string $original): bool
    {
        try {
            return is_a($class, $original, true);
        } catch (Throwable) {
            return false;
        }
    }
}

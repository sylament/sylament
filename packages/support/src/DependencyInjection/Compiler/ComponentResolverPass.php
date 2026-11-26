<?php

declare(strict_types=1);

namespace Sylament\Support\DependencyInjection\Compiler;

use LogicException;
use Sylament\Support\Components\Component;
use Sylament\Support\SylamentSupportBundle;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Throwable;

/**
 * @internal
 */
final class ComponentResolverPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('sylament_support.component_resolver')) {
            return;
        }

        $this->tagComponents($container);

        $container->getDefinition('sylament_support.component_resolver')
            ->replaceArgument('$components', ServiceLocatorTagPass::register($container, $this->collectComponents($container)));

        $this->unshareDecorators($container);
        $this->refuseRedefinitions($container);
        $this->refuseAliases($container);
        $this->refuseDuplicateTwigNames($container);
    }

    private function tagComponents(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            $class = $definition->getClass();

            if ($class === null || $definition->isAbstract() || $definition->hasTag('container.excluded') || $definition->hasTag(SylamentSupportBundle::COMPONENT_TAG)) {
                continue;
            }

            if (!$this->isComponentClass($class)) {
                continue;
            }

            $definition->addTag(SylamentSupportBundle::COMPONENT_TAG)
                ->setAutowired(true);
        }
    }

    /**
     * @return array<string, Reference>
     */
    private function collectComponents(ContainerBuilder $container): array
    {
        $components = [];

        foreach (array_keys($container->findTaggedServiceIds(SylamentSupportBundle::COMPONENT_TAG, true)) as $id) {
            $definition = $container->findDefinition($id);
            $definition->setShared(false);

            $class = $definition->getClass();

            if ($class === null) {
                continue;
            }

            // A decorator registered under an id of its own shares its class with that class's own definition, which keeps the key.
            if (isset($components[$class]) && $id !== $class) {
                continue;
            }

            $components[$class] = new Reference($id);
        }

        return $components;
    }

    private function unshareDecorators(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            $decorated = $definition->getDecoratedService()[0] ?? null;

            if (!is_string($decorated) || !$container->hasDefinition($decorated)) {
                continue;
            }

            $original = $container->getDefinition($decorated);

            if ($original->hasTag(SylamentSupportBundle::COMPONENT_TAG) || $original->hasTag('twig.component')) {
                $definition->setShared(false);
            }
        }
    }

    private function refuseRedefinitions(ContainerBuilder $container): void
    {
        foreach (array_keys($container->findTaggedServiceIds(SylamentSupportBundle::COMPONENT_TAG)) as $id) {
            $definition = $container->getDefinition($id);
            $class = $definition->getClass();

            if ($class === null || $class === $id || $definition->getDecoratedService() !== null || !$this->isComponentClass($id)) {
                continue;
            }

            throw new LogicException(sprintf(
                'The component service "%1$s" is defined with the class "%2$s", so %1$s::make() never reaches "%2$s". A component is replaced only by decorating it: put #[AsDecorator(decorates: %1$s::class)] on "%2$s".',
                $id,
                $class,
            ));
        }
    }

    private function refuseAliases(ContainerBuilder $container): void
    {
        foreach ($container->getAliases() as $id => $alias) {
            if (!$this->isComponentClass($id)) {
                continue;
            }

            $target = (string) $alias;
            $class = $container->hasDefinition($target) ? $container->getDefinition($target)->getClass() ?? $target : $target;

            throw new LogicException(sprintf(
                'The component service "%1$s" is an alias of "%2$s", so %1$s::make() never reaches "%3$s". A component is replaced only by decorating it: put #[AsDecorator(decorates: %1$s::class)] on "%3$s".',
                $id,
                $target,
                $class,
            ));
        }
    }

    private function refuseDuplicateTwigNames(ContainerBuilder $container): void
    {
        $claims = [];

        foreach ($container->findTaggedServiceIds('twig.component') as $id => $tags) {
            foreach ($tags as $tag) {
                $name = is_array($tag) ? $tag['key'] ?? null : null;

                if (!is_string($name)) {
                    continue;
                }

                $claims[$name][$id] = $container->getDefinition($id)->getClass() ?? $id;
            }
        }

        foreach ($claims as $name => $classes) {
            if (count($classes) < 2) {
                continue;
            }

            $sylament = array_filter($classes, static fn (string $class): bool => str_starts_with($class, 'Sylament\\'));

            if ($sylament === []) {
                continue;
            }

            [$first, $second] = array_keys($classes);

            throw new LogicException(sprintf(
                'The Twig components "%s" and "%s" both claim the name "%s", and UX serves one of them and drops the other without an error. Give the application\'s component a name of its own, or replace the shipped one by decorating it: put #[AsDecorator(decorates: %s::class)] on the application\'s class.',
                $first,
                $second,
                $name,
                reset($sylament),
            ));
        }
    }

    private function isComponentClass(string $class): bool
    {
        try {
            return is_subclass_of($class, Component::class);
        } catch (Throwable) {
            return false;
        }
    }
}

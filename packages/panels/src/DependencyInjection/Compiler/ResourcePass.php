<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection\Compiler;

use LogicException;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

use function Sylament\Support\blank;

/**
 * @internal
 */
final class ResourcePass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $resources = [];
        $decorated = [];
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
            $decorated[$id] = $class;

            if (! new ReflectionClass($class)->isAbstract() && $class::isDiscovered()) {
                $discoverable[] = $class;
            }
        }

        $decorators = $this->collectDecorators($container, $decorated);

        $this->refuseDerivedDecoratorSlugs($decorators);

        if ($container->hasDefinition(DiscoverableComponents::class)) {
            sort($discoverable, SORT_STRING);

            $container->findDefinition(DiscoverableComponents::class)
                ->setArgument('$resources', $discoverable);
        }

        if ($container->hasDefinition(ResourceRegistry::class)) {
            $container->findDefinition(ResourceRegistry::class)
                ->setArgument('$resources', ServiceLocatorTagPass::register($container, $resources))
                ->setArgument('$registeredClasses', $decorators);
        }
    }

    /**
     * @param array<string, class-string<Resource>> $resources the collected resources' classes, by service id
     *
     * @return array<class-string<Resource>, class-string<Resource>> each resource decorator's class, mapped to the class it decorates
     */
    private function collectDecorators(ContainerBuilder $container, array $resources): array
    {
        $decorators = [];

        foreach ($container->getDefinitions() as $id => $definition) {
            $inner = $definition->getDecoratedService()[0] ?? null;
            $decorator = $definition->getClass() ?? $id;

            if (is_string($inner) && isset($resources[$inner]) && is_subclass_of($decorator, Resource::class)) {
                $decorators[$decorator] = $resources[$inner];
            }
        }

        return $decorators;
    }

    /**
     * @param array<class-string<Resource>, class-string<Resource>> $decorators each resource decorator's class, mapped to the class it decorates
     */
    private function refuseDerivedDecoratorSlugs(array $decorators): void
    {
        foreach ($decorators as $decorator => $original) {
            if (new ReflectionClass($decorator)->isAbstract() || new ReflectionClass($original)->isAbstract()) {
                continue;
            }

            if (! blank(new ReflectionProperty($decorator, 'slug')->getValue()) || (new ReflectionMethod($decorator, 'getSlug')->class !== Resource::class) || (new ReflectionMethod($original, 'getSlug')->class !== Resource::class)) {
                continue;
            }

            $slug = new ReflectionClass($decorator)->newInstanceWithoutConstructor()->getSlug();
            $originalSlug = new ReflectionClass($original)->newInstanceWithoutConstructor()->getSlug();

            if ($slug === $originalSlug) {
                continue;
            }

            throw new LogicException(sprintf(
                'Resource decorator "%1$s" derives the slug "%2$s" from its own class name, while the resource "%3$s" it decorates has the slug "%4$s", so decorating it would move every route, route name and URL of the resource. Declare protected static ?string $slug = \'%4$s\'; on "%1$s", or another slug to move them on purpose.',
                $decorator,
                $slug,
                $original,
                $originalSlug,
            ));
        }
    }
}

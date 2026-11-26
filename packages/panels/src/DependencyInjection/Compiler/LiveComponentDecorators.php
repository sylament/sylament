<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection\Compiler;

use LogicException;
use ReflectionClass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * @internal
 */
final class LiveComponentDecorators
{
    /**
     * Unshares every definition decorating one of `$decorated`, removes the `twig.component` tag its own attribute adds, and refuses one without that attribute or with a `LiveProp` its original lacks.
     *
     * @template T of object
     *
     * @param array<string, class-string<T>> $decorated the decorated live components' classes, by service id
     * @param string $kind what the decorated components are, for the messages ("Panel page")
     * @param string $ownClass where a new `LiveProp` belongs instead, for the messages
     *
     * @return array<class-string, class-string<T>> each decorator's class, mapped to the class it decorates
     */
    public static function prepare(ContainerBuilder $container, array $decorated, string $kind, string $ownClass): array
    {
        $decorators = [];

        foreach ($container->getDefinitions() as $id => $definition) {
            $inner = $definition->getDecoratedService()[0] ?? null;

            if (!is_string($inner) || !isset($decorated[$inner])) {
                continue;
            }

            $original = $decorated[$inner];
            $class = $definition->getClass() ?? $id;

            if (!class_exists($class)) {
                throw new LogicException(sprintf('%s decorator "%s" names the class "%s", which does not exist.', $kind, $id, $class));
            }

            if ([] === new ReflectionClass($class)->getAttributes(AsLiveComponent::class)) {
                throw new LogicException(sprintf(
                    '%1$s decorator "%2$s" must carry a bare #[AsLiveComponent] attribute, as the %3$s "%4$s" it decorates does. UX Live Components recognises a live parent by reflecting the runtime object\'s own class for it, and attributes do not inherit; without it every live component nested in it is silently re-created on each re-render.',
                    $kind,
                    $class,
                    mb_strtolower($kind),
                    $original,
                ));
            }

            $added = array_diff(self::livePropNames($class), self::livePropNames($original));

            if ($added !== []) {
                throw new LogicException(sprintf(
                    '%1$s decorator "%2$s" declares the LiveProp "%3$s", which the %4$s "%5$s" it decorates lacks; UX reads the props of the decorated class, so this one never reaches the browser and a client write to it is dropped. A decorator overrides behaviour: a new LiveProp needs %6$s.',
                    $kind,
                    $class,
                    implode('", "', $added),
                    mb_strtolower($kind),
                    $original,
                    $ownClass,
                ));
            }

            $definition->setShared(false)->clearTag('twig.component');

            $decorators[$class] = $original;
        }

        return $decorators;
    }

    /**
     * @param class-string $class
     *
     * @return list<string>
     */
    private static function livePropNames(string $class): array
    {
        $names = [];

        for ($reflection = new ReflectionClass($class); $reflection !== false; $reflection = $reflection->getParentClass()) {
            foreach ($reflection->getProperties() as $property) {
                if ($property->getAttributes(LiveProp::class) !== []) {
                    $names[] = $property->getName();
                }
            }
        }

        return array_values(array_unique($names));
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Support\DependencyInjection\Compiler;

use Sylament\Support\SylamentSupportBundle;
use Symfony\Component\DependencyInjection\Compiler\AbstractRecursivePass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Hands the `Invoker` the ids a closure parameter may name but the compiled container's `has()` does not answer for: every private alias of a service, and every private service the container builds.
 * It runs before the removing passes and reaches services from the public ones as `RemoveUnusedDefinitionsPass` does, so a service that pass keeps or inlines is listed, and an entity, an enum or a class a glob registered that nothing uses is not.
 *
 * @internal
 */
final class PrivateServiceIdsPass extends AbstractRecursivePass
{
    /**
     * `FileLoader`'s test for a class name: an id that fails it, a dotted or anonymous one, is no parameter type.
     */
    private const string CLASS_NAME = '/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*+(?:\\\\[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*+)*+$/';

    protected bool $skipScalars = true;

    /**
     * @var list<string>
     */
    private array $referencedIds = [];

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('sylament_support.invoker')) {
            return;
        }

        $this->enableExpressionProcessing();
        $this->container = $container;

        try {
            $ids = [...$this->privateAliasIds($container), ...$this->builtPrivateServiceIds($container)];
        } finally {
            $this->container = null;
            $this->referencedIds = [];
        }

        $container->getDefinition('sylament_support.invoker')
            ->replaceArgument(1, array_fill_keys($ids, true));
    }

    protected function processValue(mixed $value, bool $isRoot = false): mixed
    {
        if (!$value instanceof Reference) {
            return parent::processValue($value, $isRoot);
        }

        if ($value->getInvalidBehavior() !== ContainerBuilder::IGNORE_ON_UNINITIALIZED_REFERENCE) {
            $this->referencedIds[] = (string) $value;
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private function privateAliasIds(ContainerBuilder $container): array
    {
        $ids = [];

        foreach ($container->getAliases() as $id => $alias) {
            $target = $this->resolveAlias($container, (string) $alias);

            if ($alias->isPrivate() && $this->namesType($id) && $container->hasDefinition($target) && $this->isService($container, $container->getDefinition($target))) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function builtPrivateServiceIds(ContainerBuilder $container): array
    {
        $reached = [];

        foreach ($container->getAliases() as $alias) {
            if ($alias->isPublic()) {
                $this->referencedIds[] = (string) $alias;
            }
        }

        foreach ($container->getDefinitions() as $id => $definition) {
            if ($definition->isPublic() && !$definition->isAbstract()) {
                $reached[$id] = $definition;
                $this->processValue($definition);
            }
        }

        while ($this->referencedIds !== []) {
            $referencedIds = $this->referencedIds;
            $this->referencedIds = [];

            foreach ($referencedIds as $referencedId) {
                $id = $this->resolveAlias($container, $referencedId);

                if (isset($reached[$id]) || !$container->hasDefinition($id) || $container->getDefinition($id)->isAbstract()) {
                    continue;
                }

                $reached[$id] = $container->getDefinition($id);
                $this->processValue($reached[$id]);
            }
        }

        $ids = [];

        foreach ($reached as $id => $definition) {
            $id = (string) $id;

            if ($definition->isPrivate() && $this->namesType($id) && $this->isService($container, $definition)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function namesType(string $id): bool
    {
        return preg_match(self::CLASS_NAME, $id) === 1;
    }

    private function resolveAlias(ContainerBuilder $container, string $id): string
    {
        while ($container->hasAlias($id)) {
            $id = (string) $container->getAlias($id);
        }

        return $id;
    }

    private function isService(ContainerBuilder $container, Definition $definition): bool
    {
        if ($definition->isAbstract() || $definition->hasTag('container.excluded') || $definition->hasTag(SylamentSupportBundle::COMPONENT_TAG)) {
            return false;
        }

        return $container->getReflectionClass($definition->getClass(), throw: false)?->isEnum() !== true;
    }
}

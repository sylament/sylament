<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Maps each Doctrine entity provider of `security.yaml` to the class it loads, by the id a firewall's configuration
 * names it with, into the `sylament_panels.user_classes` parameter, which is empty without one.
 *
 * @internal
 */
final class UserClassPass implements CompilerPassInterface
{
    public const string PARAMETER = 'sylament_panels.user_classes';

    /**
     * The service DoctrineBundle builds each `entity` provider from.
     */
    private const string ENTITY_PROVIDER = 'doctrine.orm.security.user.provider';

    public function process(ContainerBuilder $container): void
    {
        $userClasses = [];

        foreach ($container->getDefinitions() as $id => $definition) {
            if (! $definition instanceof ChildDefinition || $definition->getParent() !== self::ENTITY_PROVIDER) {
                continue;
            }

            $class = $definition->getArguments()[0] ?? null;

            if (is_string($class) && is_subclass_of($class, UserInterface::class)) {
                $userClasses[$id] = $class;
            }
        }

        $container->setParameter(self::PARAMETER, $userClasses);
    }
}

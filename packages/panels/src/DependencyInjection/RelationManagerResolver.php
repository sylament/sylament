<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection;

use LogicException;
use Psr\Container\ContainerInterface;
use Sylament\Panels\Resources\RelationManagers\RelationManager;

/**
 * Hands an unmounted relation manager whose gate the tabs and a relation group ask, from the class-keyed locator the
 * relation manager pass builds.
 *
 * @internal
 */
class RelationManagerResolver
{
    public function __construct(
        private readonly ContainerInterface $managers,
    ) {}

    /**
     * A fresh instance per call, its services set and its live props unset; a decorator stands in for the class it
     * decorates.
     *
     * @param class-string<RelationManager> $managerClass
     */
    public function get(string $managerClass): RelationManager
    {
        if (! $this->managers->has($managerClass)) {
            throw new LogicException(sprintf(
                'The relation manager class "%1$s" is not a registered service, so its gate cannot be asked on an instance. Register it, for example with $services->load(\'App\\\\Sylament\\\\Resources\\\\\', \'../src/Sylament/Resources/\')->autowire()->autoconfigure() in config/services.php.',
                $managerClass,
            ));
        }

        $manager = $this->managers->get($managerClass);

        if (! $manager instanceof RelationManager) {
            throw new LogicException(sprintf('The relation manager locator returned a non-manager service for %s.', $managerClass));
        }

        return $manager;
    }
}

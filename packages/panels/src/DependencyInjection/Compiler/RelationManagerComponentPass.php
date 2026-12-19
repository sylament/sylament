<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection\Compiler;

use LogicException;
use ReflectionClass;
use Sylament\Panels\DependencyInjection\RelationManagerResolver;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * @internal
 */
final class RelationManagerComponentPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $names = [];
        $decorated = [];
        $managers = [];

        foreach (array_keys($container->findTaggedServiceIds(SylamentPanelsBundle::RELATION_MANAGER_TAG)) as $id) {
            $definition = $container->findDefinition($id);

            if ($definition->isAbstract()) {
                continue;
            }

            $class = $definition->getClass() ?? $id;

            if (! is_subclass_of($class, RelationManager::class)) {
                continue;
            }

            $attributes = new ReflectionClass($class)->getAttributes(AsLiveComponent::class);

            if ([] === $attributes) {
                throw new LogicException(sprintf(
                    'Relation manager "%s" must carry a bare #[AsLiveComponent] attribute. UX Live Components recognizes a live component by reflecting for it; without it the manager is silently re-created on every re-render of the page embedding it, losing its sort, page and selection.',
                    $class,
                ));
            }

            $arguments = $attributes[0]->getArguments();

            if ([] !== $arguments) {
                throw new LogicException(sprintf(
                    'Relation manager "%s" must carry a bare #[AsLiveComponent]: the panel names, routes and templates the manager itself, so %s would be dropped.',
                    $class,
                    implode(', ', array_keys($arguments)),
                ));
            }

            $name = $class::getComponentName();

            if (isset($names[$name])) {
                throw new LogicException(sprintf('Two relation managers derive the live component name "%s": %s and %s.', $name, $names[$name], $id));
            }

            $names[$name] = $id;

            $definition
                ->clearTag('twig.component')
                ->addTag('twig.component', [
                    'key' => $name,
                    'live' => true,
                    'route' => SylamentPanelsBundle::LIVE_ROUTE,
                    'method' => 'post',
                    'url_reference_type' => UrlGeneratorInterface::ABSOLUTE_PATH,
                    'expose_public_props' => true,
                    'attributes_var' => 'attributes',
                    'template_from_method' => 'getTemplate',
                ])
                ->addTag('controller.service_arguments');

            $managers[$class] = new Reference($id);
            $decorated[$id] = $class;
        }

        LiveComponentDecorators::prepare($container, $decorated, 'Relation manager', 'a relation manager class of its own registered on the resource');

        if ($container->hasDefinition(RelationManagerResolver::class)) {
            $container->findDefinition(RelationManagerResolver::class)
                ->setArgument('$managers', ServiceLocatorTagPass::register($container, $managers));
        }
    }
}

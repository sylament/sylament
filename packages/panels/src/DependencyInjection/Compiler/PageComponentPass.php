<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection\Compiler;

use LogicException;
use ReflectionClass;
use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Resources\Pages\Page as ResourcePage;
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
final class PageComponentPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $pages = [];
        $names = [];
        $decorated = [];
        $discoverable = [];

        foreach (array_keys($container->findTaggedServiceIds(SylamentPanelsBundle::PAGE_TAG)) as $id) {
            $definition = $container->findDefinition($id);

            if ($definition->isAbstract()) {
                continue;
            }

            $class = $definition->getClass() ?? $id;

            if (! is_subclass_of($class, Page::class)) {
                continue;
            }

            $attributes = new ReflectionClass($class)->getAttributes(AsLiveComponent::class);

            if ([] === $attributes) {
                throw new LogicException(sprintf(
                    'Panel page "%s" must carry a bare #[AsLiveComponent] attribute. UX Live Components recognizes a live parent by reflecting for it; without it every live component nested in this page is silently re-created on each re-render.',
                    $class,
                ));
            }

            $arguments = $attributes[0]->getArguments();

            if ([] !== $arguments) {
                throw new LogicException(sprintf(
                    'Panel page "%s" must carry a bare #[AsLiveComponent]: the panel names, routes and templates the page itself, so %s would be dropped.',
                    $class,
                    implode(', ', array_keys($arguments)),
                ));
            }

            $name = $class::getComponentName();

            if (isset($names[$name])) {
                throw new LogicException(sprintf('Two panel pages derive the live component name "%s": %s and %s.', $name, $names[$name], $id));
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

            $pages[$class] = new Reference($id);
            $decorated[$id] = $class;

            if (! is_subclass_of($class, SimplePage::class) && ! new ReflectionClass($class)->isAbstract() && $class::isDiscovered()) {
                $discoverable[] = $class;
            }
        }

        if ($container->hasDefinition(DiscoverableComponents::class)) {
            sort($discoverable, SORT_STRING);

            $container->findDefinition(DiscoverableComponents::class)
                ->setArgument('$pages', $discoverable);
        }

        $decorators = LiveComponentDecorators::prepare($container, $decorated, 'Panel page', 'a page class of its own registered in the panel');

        foreach ($container->getDefinitions() as $id => $definition) {
            $inner = $definition->getDecoratedService()[0] ?? null;

            if (is_string($inner) && isset($decorated[$inner]) && is_subclass_of($definition->getClass() ?? $id, Page::class)) {
                $definition->addMethodCall('setRegisteredClass', [$decorated[$inner]]);
            }
        }

        foreach ($decorators as $decorator => $original) {
            if (is_subclass_of($original, ResourcePage::class) || !is_subclass_of($decorator, Page::class) || $decorator::getSlug() === $original::getSlug()) {
                continue;
            }

            throw new LogicException(sprintf(
                'Panel page decorator "%1$s" has the slug "%2$s", but the panel routes the page "%3$s" it decorates at "%4$s", so the decorator would mint URLs under a route that does not exist. Declare protected static ?string $slug = \'%4$s\'; on "%1$s".',
                $decorator,
                $decorator::getSlug(),
                $original,
                $original::getSlug(),
            ));
        }

        $locator = ServiceLocatorTagPass::register($container, $pages);

        if ($container->hasDefinition(PageController::class)) {
            $container->findDefinition(PageController::class)
                ->setArgument('$pages', $locator);
        }

        if ($container->hasDefinition(PageResolver::class)) {
            $container->findDefinition(PageResolver::class)
                ->setArgument('$pages', $locator);
        }
    }
}

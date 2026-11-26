<?php

declare(strict_types=1);

namespace Sylament\Support\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Removes the `twig.component` tag a decorator of a Twig component carries through its own attribute, before UX's `TwigComponentPass` reads the tags at priority 0, because the decorator serves under the decorated component's name and its own tag would claim that name a second time.
 *
 * @internal
 */
final class TwigComponentDecoratorPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            $decorated = $definition->getDecoratedService()[0] ?? null;

            if (is_string($decorated) && $container->hasDefinition($decorated) && $container->getDefinition($decorated)->hasTag('twig.component')) {
                $definition->clearTag('twig.component');
            }
        }
    }
}

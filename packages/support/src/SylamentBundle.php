<?php

declare(strict_types=1);

namespace Sylament\Support;

use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * @internal the base of the package bundles; a plugin bundle extends `AbstractBundle`
 */
abstract class SylamentBundle extends AbstractBundle
{
    protected function prependAssetMapper(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('framework', [
            'asset_mapper' => [
                'paths' => [
                    $this->getPath() . '/assets/dist' => '@sylament/' . Container::underscore(mb_substr($this->getName(), mb_strlen('Sylament'), -mb_strlen('Bundle'))),
                ],
            ],
        ]);
    }

    /**
     * Whether the kernel runs the bundle class: `ContainerBuilder::willBeAvailable()` answers false for a package the
     * application requires for development, even in `dev`, so a guard on an optional bundle reads `kernel.bundles`.
     */
    protected function hasKernelBundle(ContainerBuilder $container, string $bundleClass): bool
    {
        $bundles = $container->getParameter('kernel.bundles');

        return is_array($bundles) && in_array($bundleClass, $bundles, true);
    }
}

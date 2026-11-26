<?php

declare(strict_types=1);

namespace Sylament\Support\Twig\Extension;

use Sylament\Support\Twig\ViewManager;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class RenderHookExtension extends AbstractExtension
{
    /**
     * @return array<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('sy_render_hook', [ViewManager::class, 'renderHook']),
            new TwigFunction('sy_has_render_hook', [ViewManager::class, 'hasRenderHook']),
        ];
    }
}

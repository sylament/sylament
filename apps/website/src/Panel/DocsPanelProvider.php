<?php

declare(strict_types=1);

namespace Sylament\Website\Panel;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Website\Example\ExampleClassLoader;

/**
 * Serves every page example at `/docs-preview/<slug>`, with no importmap entrypoint of its
 * own: the compile writes the frame's scripts.
 */
final class DocsPanelProvider extends PanelProvider
{
    public const string PATH = 'docs-preview';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('docs')
            ->path(self::PATH)
            ->pages(ExampleClassLoader::pageClasses())
            ->importmap([]);
    }
}

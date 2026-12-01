<?php

declare(strict_types=1);

namespace Sylament\Website\Panel;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Website\Example\ExampleClassLoader;

/**
 * Serves every page example at `/docs-preview/<slug>`, with the head contract's importmap and
 * bootstrap module, so a page PHP serves has its controllers; the compile swaps both for the
 * frame's own head.
 */
final class DocsPanelProvider extends PanelProvider
{
    public const string PATH = 'docs-preview';

    public const string BOOTSTRAP = '/sylament/bootstrap.js';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('docs')
            ->path(self::PATH)
            ->pages(ExampleClassLoader::pageClasses())
            ->importmap([self::BOOTSTRAP]);
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Website\Panel;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Website\Example\ExampleClassLoader;

/**
 * Serves every page example with a preview at `/docs-preview/<slug>`, with the head contract's
 * importmap and bootstrap module, so a page PHP serves has its controllers. `AssetWriter::framePage()`
 * swaps the compiled frame's importmap for the head contract's and adds the contract's bootstrap
 * script beside the inline import, and both name the same module, which the browser runs once.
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

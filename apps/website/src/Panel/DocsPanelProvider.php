<?php

declare(strict_types=1);

namespace Sylament\Website\Panel;

use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Resources\Resource;

/**
 * Serves one framed example at `/docs-preview/<example>`, holding only the pages and resources its file
 * declares, with the head contract's importmap and bootstrap module, so a page PHP serves has its
 * controllers. `AssetWriter::framePage()` swaps the compiled frame's importmap for the head contract's
 * and adds the contract's bootstrap script beside the inline import, and both name the same module,
 * which the browser runs once.
 */
final class DocsPanelProvider extends PanelProvider
{
    public const string PATH = 'docs-preview';

    public const string BOOTSTRAP = '/sylament/bootstrap.js';

    /**
     * The site's own icon, which the shell's `sync.mjs` copies from `brand/favicon/` to the root the Worker serves.
     */
    public const string FAVICON = '/favicon.svg';

    /**
     * @param string                       $example   the example's name, as its `<Example>` tag writes it
     * @param list<class-string<Page>>     $pages
     * @param list<class-string<Resource>> $resources
     */
    public function __construct(
        private readonly string $example,
        private readonly array $pages,
        private readonly array $resources,
    ) {}

    /**
     * The id of the panel serving the example: its name with dots for slashes, as the route names it
     * prefixes are dotted.
     */
    public static function panelId(string $example): string
    {
        return str_replace('/', '.', $example);
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id(self::panelId($this->example))
            ->path(self::PATH . '/' . $this->example)
            ->pages($this->pages)
            ->resources($this->resources)
            ->favicon(self::FAVICON)
            ->importmap([self::BOOTSTRAP]);
    }
}

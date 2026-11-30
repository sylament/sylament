<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use LogicException;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\Tag;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Writes the exports an AI agent reads: `llms.txt`, and every page as Markdown with its examples' code
 * written out in full instead of their previews.
 */
final readonly class LlmsWriter
{
    public function __construct(
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * @param array<int, RenderedExample> $examplesByLine each tag's example, keyed by the tag's line
     */
    public function writePage(Page $page, array $examplesByLine, string $out): void
    {
        $body = PageWriter::replaceTags($page, $page->markdown, static fn (Tag $tag): string => PageWriter::fence(
            $examplesByLine[$tag->line] ?? throw new LogicException(sprintf('No example was rendered for %s.md:%d.', $page->path, $tag->line)),
        ));

        $this->filesystem->dumpFile(
            "{$out}/public/docs/{$page->path}.md",
            "# {$page->title}\n\n" . ($page->description === null ? '' : "{$page->description}\n\n") . $body,
        );
    }

    /**
     * @param list<Page> $pages
     */
    public function writeIndex(array $pages, string $out): void
    {
        $items = array_map(
            static fn (Page $page): string => "- [{$page->title}](/docs/{$page->path}.md)" . ($page->description === null ? '' : ": {$page->description}") . "\n",
            $pages,
        );

        $this->filesystem->dumpFile(
            "{$out}/public/llms.txt",
            "# Sylament\n\n> Sylament ports Filament's PHP packages to Symfony.\n\n## Docs\n\n" . implode('', $items),
        );
    }
}

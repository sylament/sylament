<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use LogicException;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Page\Navigation;
use Sylament\Website\Page\NavigationGroup;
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
    ) {}

    /**
     * @param array<int, RenderedExample> $examplesByLine each tag's example, keyed by the tag's line
     */
    public function writePage(Page $page, array $examplesByLine, string $out): void
    {
        $body = PageWriter::replaceTags($page, $page->markdown, static fn(Tag $tag): string => PageWriter::fence(
            $examplesByLine[$tag->line] ?? throw new LogicException(sprintf('No example was rendered for %s.md:%d.', $page->path, $tag->line)),
        ));

        $featureTags = implode('', array_map(
            static fn(array $row): string => $row['label'] . ': ' . implode(', ', array_map(static fn(array $link): string => "[{$link['label']}]({$link['href']})", $row['links'])) . "\n\n",
            PageWriter::featureTags($page),
        ));

        $this->filesystem->dumpFile(
            "{$out}/public/docs/{$page->path}.md",
            "# {$page->title}\n\n{$page->description}\n\n" . $featureTags . $body,
        );
    }

    public function writeIndex(Navigation $navigation, string $out): void
    {
        $ungrouped = array_values(array_filter($navigation->entries, static fn(Page|NavigationGroup $entry): bool => $entry instanceof Page));
        $text = "# Sylament\n\n> Sylament is a server-driven UI framework for Symfony: you describe forms, tables, actions and admin panels as PHP objects, and it renders them with Twig and keeps them live with Symfony UX Live Components.\n\n"
            . "Sylament is still under active development: until 1.0, any API may change between releases. Each entry links its page as Markdown, with every example's code in place of its live preview.\n";

        if ($ungrouped !== []) {
            $text .= "\n## Docs\n\n" . $this->list($ungrouped);
        }

        foreach ($navigation->entries as $entry) {
            if ($entry instanceof NavigationGroup) {
                $text .= "\n## {$entry->label}\n\n" . $this->list($entry->pages);
            }
        }

        $this->filesystem->dumpFile("{$out}/public/llms.txt", $text);
    }

    /**
     * @param list<Page> $pages
     */
    private function list(array $pages): string
    {
        return implode('', array_map(
            static fn(Page $page): string => "- [{$page->title}](/docs/{$page->path}.md): {$page->description}\n",
            $pages,
        ));
    }
}

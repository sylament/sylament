<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use LogicException;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Page\LinkRewriter;
use Sylament\Website\Page\Navigation;
use Sylament\Website\Page\NavigationGroup;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\Tag;
use Sylament\Website\Page\UtilitySet;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Writes the exports an AI agent reads: `llms.txt`, and every page as Markdown with its examples' code
 * written out in full instead of their previews. Every link in them is absolute, because an agent often
 * holds a copy without the URL it came from.
 */
final readonly class LlmsWriter
{
    public const string SITE_URL = 'https://sylament.com';

    public function __construct(
        private LinkRewriter $linkRewriter,
        private Filesystem $filesystem = new Filesystem(),
    ) {}

    /**
     * @param array<int, RenderedExample|UtilitySet> $examplesByLine each tag's rendering, keyed by the tag's line
     */
    public function writePage(Page $page, array $examplesByLine, string $out): void
    {
        $body = PageWriter::replaceTags(
            $page,
            PageWriter::rewriteLinks($page, fn(string $href, int $line): string => $this->markdownUrl($page, $href, $line)),
            static function (Tag $tag) use ($page, $examplesByLine): string {
                $rendered = $examplesByLine[$tag->line] ?? throw new LogicException(sprintf('Nothing was rendered for the <%s> tag at %s.md:%d.', $tag->name, $page->path, $tag->line));

                return $rendered instanceof UtilitySet ? UtilityInjectionTable::markdown($rendered) : PageWriter::fence($rendered);
            },
        );

        $featureTags = implode('', array_map(
            fn(array $row): string => $row['label'] . ': ' . implode(', ', array_map(fn(array $link): string => "[{$link['label']}]({$this->markdownUrl($page, $link['href'], 1)})", $row['links'])) . "\n\n",
            PageWriter::featureTags($page),
        ));

        $this->filesystem->dumpFile(
            "{$out}/public" . PageWriter::markdownUrl($page),
            "# {$page->title}\n\n{$page->description}\n\n> " . PageWriter::PRE_RELEASE_NOTICE . "\n\n" . $featureTags . $body,
        );
    }

    public function writeIndex(Navigation $navigation, string $out): void
    {
        $ungrouped = array_values(array_filter($navigation->entries, static fn(Page|NavigationGroup $entry): bool => $entry instanceof Page));
        $text = "# Sylament\n\n> Sylament is a server-driven UI framework for Symfony: you describe forms, tables, actions and admin panels as PHP objects, and it renders them with Twig and keeps them live with Symfony UX Live Components.\n\n"
            . PageWriter::PRE_RELEASE_NOTICE . " Each entry links its page as Markdown, with every example's code in place of its live preview. "
            . "A page's own URL serves the same Markdown to a request that sends `Accept: text/markdown`, as does that URL with `.md` in place of its trailing slash.\n";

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
     * A subgroup is an item of its group's list holding its pages one level in, so a page listed after it
     * still reads as its group's.
     *
     * @param list<Page|NavigationGroup> $entries
     */
    private function list(array $entries, string $indent = ''): string
    {
        return implode('', array_map(
            fn(Page|NavigationGroup $entry): string => $entry instanceof NavigationGroup
                ? "{$indent}- {$entry->label}\n" . $this->list($entry->pages, $indent . '  ')
                : "{$indent}- [{$entry->title}](" . self::SITE_URL . PageWriter::markdownUrl($entry) . "): {$entry->description}\n",
            $entries,
        ));
    }

    /**
     * A relative page link as the absolute URL of its target's Markdown copy; any other href unchanged.
     */
    private function markdownUrl(Page $page, string $href, int $line): string
    {
        $url = $this->linkRewriter->rewriteToMarkdown($href, $page->path, $line);

        return $url === $href ? $href : self::SITE_URL . $url;
    }
}

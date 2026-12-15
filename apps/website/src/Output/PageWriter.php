<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use Closure;
use Dom\HTMLDocument;
use LogicException;
use Sylament\Website\CompileError;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Page\AlertConverter;
use Sylament\Website\Page\FieldFeatures;
use Sylament\Website\Page\LinkRewriter;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\Tag;
use Sylament\Website\Page\UtilitySet;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Yaml\Yaml;

/**
 * Writes a page as the plain Markdown Starlight presents: each example's preview above its code.
 */
final readonly class PageWriter
{
    public const string EDIT_URL = 'https://github.com/sylament/sylament/edit/main/docs/public/';

    /**
     * The one statement of Sylament's release status: every page's banner, each Markdown copy and `llms.txt`
     * carry it, and no page repeats it, so the release deletes it here.
     */
    public const string PRE_RELEASE_NOTICE = 'Sylament is in development: until 1.0, any API may change between releases.';

    private const string INLINE_LINK = '/!?\[(?:[^\[\]\\\\]|\\\\.)*\]\(\s*<?(?<href>[^\s<>()]+)(?<end>)>?(?:\s+(?:"[^"]*"|\'[^\']*\'))?\s*\)/';

    private const string REFERENCE_LINK = '/^ {0,3}\[(?!\^)[^\]]+\]:[ \t]*<?(?<href>[^\s<>]+)(?<end>)/m';

    public function __construct(
        #[Autowire(param: 'sylament_docs.source_root')]
        private string $sourceRoot,
        private LinkRewriter $linkRewriter,
        private AlertConverter $alertConverter,
        private Filesystem $filesystem = new Filesystem(),
    ) {}

    /**
     * @param array<int, RenderedExample|UtilitySet> $examplesByLine each tag's rendering, keyed by the tag's line
     * @param string|null                 $notificationsHost the host a notification sent by a live example appears in, written once at the end of a page that has one
     */
    public function write(Page $page, array $examplesByLine, string $out, ?string $notificationsHost = null): void
    {
        $idsOnPage = [];
        $hasLiveRoot = false;

        $masked = self::maskCode($page->markdown);

        foreach (explode("\n", $masked) as $index => $line) {
            if (str_starts_with($line, ':::')) {
                throw new CompileError($page->path . '.md', $page->bodyLine + $index, 'write a callout as a GitHub alert (> [!NOTE]), never as :::');
            }
        }

        $this->alertConverter->refuse($masked, $page->path . '.md', $page->bodyLine);

        $markdown = self::replaceTags($page, self::rewriteLinks($page, fn(string $href, int $line): string => $this->siteUrl($page, $href, $line)), function (Tag $tag, int $number) use ($page, $examplesByLine, &$idsOnPage, &$hasLiveRoot): string {
            $example = $examplesByLine[$tag->line] ?? throw new LogicException(sprintf('Nothing was rendered for the <%s> tag at %s.md:%d.', $tag->name, $page->path, $tag->line));

            if ($example instanceof UtilitySet) {
                return UtilityInjectionTable::html($example);
            }

            if ($example->html === null) {
                return self::fence($example);
            }

            if ($example->framed) {
                $preview = sprintf('<iframe class="sy-docs-frame" src="%s" title="%s preview" loading="lazy"></iframe>', AssetWriter::frameUrl($page, $number), htmlspecialchars($page->title, ENT_QUOTES));
            } else {
                $html = mb_trim(Html::collapseBlankLines($example->html));
                $hasLiveRoot = $hasLiveRoot || Html::hasLiveRoot($html);
                $idsOnPage = $this->addIds($page, $tag, $html, $idsOnPage);
                $preview = "<div class=\"not-content sy-docs-preview\" data-pagefind-ignore>\n{$html}\n</div>";
            }

            return "<div class=\"sy-docs-example\">\n{$preview}\n\n" . self::fence($example) . "\n\n</div>";
        });

        if ($hasLiveRoot) {
            $notificationsHost ?? throw new LogicException(sprintf('%s.md holds a live example but no notifications host was given.', $page->path));
            $markdown = mb_rtrim($markdown) . "\n\n<div class=\"not-content sy-docs-notifications\" data-pagefind-ignore>\n" . mb_trim(Html::collapseBlankLines($notificationsHost)) . "\n</div>\n";
        }

        $frontMatter = [
            'title' => $page->title,
            'description' => $page->description,
            'editUrl' => self::EDIT_URL . $page->path . '.md',
            'markdownUrl' => self::markdownUrl($page),
            'banner' => ['content' => htmlspecialchars(self::PRE_RELEASE_NOTICE)],
            'head' => [
                ['tag' => 'link', 'attrs' => ['rel' => 'alternate', 'type' => 'text/markdown', 'href' => self::markdownUrl($page)]],
                ['tag' => 'link', 'attrs' => ['rel' => 'describedby', 'type' => 'text/plain', 'href' => '/llms.txt']],
            ],
        ];

        if ($page->component !== null) {
            $frontMatter['featureTags'] = array_map(fn(array $row): array => [
                'label' => $row['label'],
                'links' => array_map(fn(array $link): array => ['label' => $link['label'], 'href' => $this->siteUrl($page, $link['href'], 1)], $row['links']),
            ], self::featureTags($page));
        }

        $this->filesystem->dumpFile(
            "{$out}/content/docs/{$page->path}.md",
            "---\n" . Yaml::dump($frontMatter) . "---\n\n" . $this->alertConverter->convert($markdown),
        );
    }

    /**
     * Replaces each tag's line of the page body with what `$replacement` gives for it, the tag numbered
     * by its position on the page from 1.
     *
     * @param Closure(Tag, int): string $replacement
     */
    public static function replaceTags(Page $page, string $markdown, Closure $replacement): string
    {
        $lines = explode("\n", $markdown);

        foreach ($page->tags as $index => $tag) {
            $line = $lines[$tag->line - $page->bodyLine] ?? '';

            if (! str_contains($line, "<{$tag->name}")) {
                throw new LogicException(sprintf('%s.md:%d holds no <%s> tag where the parser found one.', $page->path, $tag->line, $tag->name));
            }

            if (! str_starts_with($line, "<{$tag->name}")) {
                throw new CompileError($page->path . '.md', $tag->line, "<{$tag->name}> must start its line, outside any list or quote");
            }

            $lines[$tag->line - $page->bodyLine] = $replacement($tag, $index + 1);
        }

        return implode("\n", $lines);
    }

    /**
     * The rows of tags under a field page's title, each link relative to the page's folder, as its body writes one.
     *
     * @return list<array{label: string, links: list<array{label: string, href: string}>}> none for a page that names no component
     */
    public static function featureTags(Page $page): array
    {
        if ($page->component === null) {
            return [];
        }

        return array_map(static fn(array $row): array => [
            'label' => $row['label'],
            'links' => array_map(static function (array $tag) use ($page): array {
                [$target, $fragment] = explode('#', $tag['target'], 2);

                return ['label' => $tag['label'], 'href' => Path::makeRelative($target, dirname($page->path)) . '#' . $fragment];
            }, $row['tags']),
        ], FieldFeatures::rows($page->component));
    }

    /**
     * A fenced code block, its fence longer than any run of backticks in the code.
     */
    public static function fence(RenderedExample $example): string
    {
        preg_match_all('/`+/', $example->code, $runs);
        $fence = str_repeat('`', max([3, ...array_map(static fn(string $run): int => mb_strlen($run) + 1, $runs[0])]));

        return "{$fence}{$example->language}\n{$example->code}\n{$fence}";
    }

    /**
     * The URL of the page's Markdown copy, which `LlmsWriter` writes.
     */
    public static function markdownUrl(Page $page): string
    {
        return "/docs/{$page->path}.md";
    }

    /**
     * Replaces the href of each link in the body, outside code, with what `$rewrite` gives for it.
     *
     * @param Closure(string $href, int $line): string $rewrite takes the href and its line in the page's file
     */
    public static function rewriteLinks(Page $page, Closure $rewrite): string
    {
        $markdown = $page->markdown;
        $masked = self::maskCode($markdown);

        preg_match_all(self::INLINE_LINK, $masked, $inline, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        preg_match_all(self::REFERENCE_LINK, $masked, $reference, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $links = array_map(static fn(array $match): array => [$match['href'][0], $match['href'][1], $match['end'][1]], [...$inline, ...$reference]);
        usort($links, static fn(array $first, array $second): int => $second[1] <=> $first[1]);

        foreach ($links as [$href, $start, $end]) {
            $url = $rewrite($href, $page->bodyLine + mb_substr_count(mb_strcut($markdown, 0, $start), "\n"));

            if ($url !== $href) {
                $markdown = mb_strcut($markdown, 0, $start) . $url . mb_strcut($markdown, $end);
            }
        }

        return $markdown;
    }

    /**
     * A relative page link's site URL, once its target exists; any other href unchanged.
     *
     * @param int $line the link's line in the page's file, for the error
     */
    private function siteUrl(Page $page, string $href, int $line): string
    {
        $url = $this->linkRewriter->rewrite($href, $page->path, $line);

        if ($url === $href) {
            return $url;
        }

        $target = Path::canonicalize(dirname($page->path . '.md') . '/' . explode('#', $href, 2)[0]);

        if (! is_file("{$this->sourceRoot}/{$target}")) {
            throw new CompileError($page->path . '.md', $line, "the link {$href} targets {$target}, which does not exist");
        }

        return $url;
    }

    /**
     * Blanks fenced code and code spans byte for byte, newlines kept, so a link inside code is never
     * rewritten and every offset still points into the unmasked text.
     */
    private static function maskCode(string $markdown): string
    {
        $blank = static fn(string $code): string => preg_replace('/[^\n]/', ' ', $code) ?? throw new LogicException('Could not mask code.');
        $lines = explode("\n", $markdown);
        $fence = null;

        foreach ($lines as $index => $line) {
            if ($fence !== null) {
                if (preg_match('/^ {0,3}' . preg_quote($fence, '/') . '+\s*$/', $line) === 1) {
                    $fence = null;
                }

                $lines[$index] = $blank($line);
            } elseif (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $opening) === 1) {
                $fence = $opening[1];
                $lines[$index] = $blank($line);
            }
        }

        return preg_replace_callback('/(`+)(?!`).*?(?<!`)\1(?!`)/', static fn(array $span): string => $blank($span[0]), implode("\n", $lines))
            ?? throw new LogicException('Could not mask the code spans.');
    }

    /**
     * Every id is unique on a page, or a label, an anchor or a script finds the wrong element.
     *
     * @param array<string, true> $idsOnPage
     *
     * @return array<string, true>
     */
    private function addIds(Page $page, Tag $tag, string $html, array $idsOnPage): array
    {
        foreach (HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR)->querySelectorAll('[id]') as $element) {
            $id = (string) $element->getAttribute('id');

            if (isset($idsOnPage[$id])) {
                throw new CompileError($page->path . '.md', $tag->line, sprintf('the id "%s" is already on the page: an earlier example writes it too, so change it in one of them', $id));
            }

            $idsOnPage[$id] = true;
        }

        return $idsOnPage;
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\FrontMatter\Exception\InvalidFrontMatterException;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;
use LogicException;
use Sylament\Forms\Components\Field;
use Sylament\Website\CompileError;

final readonly class PageParser
{
    private const string TAG_START = '/^<([A-Z][A-Za-z]*)\b/';

    private const string SELF_CLOSING_TAG = '/^<[A-Z][A-Za-z]*((?:\s+[A-Za-z][\w-]*(?:="[^"]*")?)*)\s*\/>$/';

    private const string ATTRIBUTE = '/([A-Za-z][\w-]*)(?:="([^"]*)")?/';

    private FrontMatterExtension $frontMatter;

    private MarkdownParser $parser;

    public function __construct()
    {
        $this->frontMatter = new FrontMatterExtension();

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension($this->frontMatter);

        $this->parser = new MarkdownParser($environment);
    }

    public function parse(string $sourceRoot, string $relativeFile): Page
    {
        if (! str_ends_with($relativeFile, '.md')) {
            throw new LogicException(sprintf('%s is not a .md page.', $relativeFile));
        }

        $file = $sourceRoot . '/' . $relativeFile;
        $source = is_file($file) && is_readable($file) ? file_get_contents($file) : false;

        if ($source === false) {
            throw new LogicException(sprintf('Could not read %s.', $file));
        }

        try {
            $document = $this->parser->parse($source);
            $input = $this->frontMatter->getFrontMatterParser()->parse($source);
        } catch (InvalidFrontMatterException $invalidFrontMatterException) {
            throw new CompileError($relativeFile, 1, 'the frontmatter is not valid YAML: ' . $invalidFrontMatterException->getMessage(), $invalidFrontMatterException);
        }

        $frontMatter = $document->data->get('front_matter', []);
        $title = is_array($frontMatter) ? $frontMatter['title'] ?? null : null;
        $description = is_array($frontMatter) ? $frontMatter['description'] ?? null : null;

        if (! is_string($title) || $title === '') {
            throw new CompileError($relativeFile, 1, 'the frontmatter needs a non-empty title');
        }

        if (! is_string($description) || $description === '') {
            throw new CompileError($relativeFile, 1, 'the frontmatter needs a non-empty description');
        }

        if (preg_match('/\R/', $description) === 1) {
            throw new CompileError($relativeFile, 1, 'the frontmatter needs a one-line description');
        }

        $component = null;

        if (array_key_exists('component', $frontMatter)) {
            $component = $frontMatter['component'];

            if (! is_string($component) || $component === '') {
                throw new CompileError($relativeFile, 1, "the frontmatter's component needs a class name");
            }

            if (! class_exists($component)) {
                throw new CompileError($relativeFile, 1, "the frontmatter's component {$component} is no class");
            }

            if (! is_subclass_of($component, Field::class)) {
                throw new CompileError($relativeFile, 1, sprintf("the frontmatter's component %s is no subclass of %s", $component, Field::class));
            }
        }

        $tags = [];

        foreach ($document->iterator() as $node) {
            if ($node instanceof HtmlBlock) {
                $tag = $this->readTag($node, $relativeFile);

                if ($tag instanceof Tag) {
                    TagDefinitions::validate($tag, $relativeFile);
                    $tags[] = $tag;
                } else {
                    $this->refuseDeclaredTag($node->getLiteral(), $node->getStartLine() ?? throw new LogicException('league/commonmark gave an HTML block no start line.'), $relativeFile);
                }
            } elseif ($node instanceof HtmlInline) {
                if (preg_match(self::TAG_START, $node->getLiteral(), $match) === 1) {
                    throw new CompileError($relativeFile, $this->inlineLine($node, $source), "<{$match[1]}> must stand alone, with a blank line before and after it; write it in backticks when it is prose, as in `Collection<User>`");
                }

                $this->refuseDeclaredTag($node->getLiteral(), $this->inlineLine($node, $source), $relativeFile);
            }
        }

        return new Page(
            path: mb_substr($relativeFile, 0, -3),
            title: $title,
            description: $description,
            markdown: $input->getContent(),
            tags: $tags,
            // The body is the source's suffix after the frontmatter and the blank lines that follow it.
            bodyLine: mb_substr_count($source, "\n") - mb_substr_count($input->getContent(), "\n") + 1,
            component: $component,
        );
    }

    /**
     * A declared tag's opening or closing form in any letter case, in HTML that is not itself the tag,
     * would reach the page as raw HTML and vanish without a preview.
     */
    private function refuseDeclaredTag(string $html, int $line, string $relativeFile): void
    {
        $names = implode('|', array_map(preg_quote(...), TagDefinitions::names()));

        if (preg_match("/<\/?({$names})\b/i", $html, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return;
        }

        $name = array_find(TagDefinitions::names(), static fn(string $declared): bool => strcasecmp($declared, $match[1][0]) === 0) ?? $match[1][0];

        throw new CompileError($relativeFile, $line + mb_substr_count(mb_strcut($html, 0, $match[0][1]), "\n"), "<{$name}> must stand alone, with a blank line before and after it");
    }

    private function readTag(HtmlBlock $block, string $relativeFile): ?Tag
    {
        $literal = mb_trim($block->getLiteral());

        if (preg_match(self::TAG_START, $literal, $start) !== 1) {
            return null;
        }

        $line = $block->getStartLine() ?? throw new LogicException('league/commonmark gave an HTML block no start line.');

        if (preg_match(self::SELF_CLOSING_TAG, $literal, $tag) !== 1) {
            throw new CompileError($relativeFile, $line, "<{$start[1]}> must be one self-closing tag on its own line");
        }

        preg_match_all(self::ATTRIBUTE, $tag[1], $matches, PREG_SET_ORDER);
        $attributes = [];

        foreach ($matches as $attribute) {
            if (array_key_exists($attribute[1], $attributes)) {
                throw new CompileError($relativeFile, $line, "<{$start[1]}> repeats the attribute {$attribute[1]}");
            }

            $attributes[$attribute[1]] = $attribute[2] ?? true;
        }

        return new Tag($start[1], $attributes, $line);
    }

    /**
     * An inline node keeps no line of its own: count the line breaks before it in the nearest block that has one
     * (a table cell has none, so a tag in a table names the table's first line). Besides the Newline nodes, an inline
     * HTML literal keeps its own line breaks and a code span's become spaces, so the span is found again in the source.
     */
    private function inlineLine(HtmlInline $inline, string $source): int
    {
        $block = $inline->parent();

        while ($block instanceof Node && (!$block instanceof AbstractBlock || $block->getStartLine() === null)) {
            $block = $block->parent();
        }

        $line = $block?->getStartLine() ?? throw new LogicException('league/commonmark gave an inline HTML tag no block with a start line.');

        $blockEnd = $block->getEndLine() ?? $block->getStartLine();
        $text = implode("\n", array_slice(preg_split('/\R/', $source) ?: [], $line - 1, $blockEnd - $line + 1));
        $offset = 0;

        foreach ($block->iterator() as $node) {
            if ($node === $inline) {
                return $line;
            }

            if ($node instanceof Newline) {
                $line++;
            } elseif ($node instanceof HtmlInline) {
                $line += mb_substr_count($node->getLiteral(), "\n");
            } elseif ($node instanceof Code) {
                $pattern = '/' . implode('(?: |\n[ \t]*)', array_map(static fn(string $word): string => preg_quote($word, '/'), explode(' ', $node->getLiteral()))) . '/';

                if (preg_match($pattern, $text, $span, PREG_OFFSET_CAPTURE, $offset) === 1) {
                    $line += mb_substr_count($span[0][0], "\n");
                    $offset = $span[0][1] + mb_strlen($span[0][0], '8bit');
                }
            }
        }

        return $line;
    }
}

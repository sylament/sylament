<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Documentation;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Parser\MarkdownParser;
use Sylament\Tests\Architecture\CaseExactPaths;
use Sylament\Tests\Architecture\TrackedFiles;

/**
 * Reads the repository's markdown (CLAUDE.md, .claude/ and docs/) for the documentation scans: its links, anchors
 * and milestone labels.
 */
final class DocumentationFiles
{
    /**
     * @var array<string, list<string>> anchors by file path
     */
    private static array $anchors = [];

    public static function repositoryRoot(): string
    {
        return dirname(__DIR__, 3);
    }

    /**
     * @return list<string> the tracked markdown files under CLAUDE.md, .claude/ and docs/
     */
    public static function markdownFiles(): array
    {
        return array_values(array_filter(
            TrackedFiles::in(self::repositoryRoot()),
            static fn(string $file): bool => ('CLAUDE.md' === $file || str_starts_with($file, '.claude/') || str_starts_with($file, 'docs/')) && str_ends_with($file, '.md'),
        ));
    }

    /**
     * A path git ignores on purpose, such as the local docs/superpowers/, which a clean checkout does not have.
     */
    public static function isIgnored(string $path): bool
    {
        exec('git -C ' . escapeshellarg(self::repositoryRoot()) . ' check-ignore -q ' . escapeshellarg($path), $output, $status);

        return 0 === $status;
    }

    /**
     * @return list<string> CLAUDE.md, the rules and the skills
     */
    public static function instructionFiles(): array
    {
        return array_values(array_filter(
            self::markdownFiles(),
            static fn(string $file): bool => 'CLAUDE.md' === $file || str_starts_with($file, '.claude/'),
        ));
    }

    /**
     * The content with fenced code blocks and inline code spans blanked out, so examples are not read as links.
     */
    public static function prose(string $content): string
    {
        return (string) preg_replace('/`[^`\n]*`/', '``', self::withoutFences($content));
    }

    /**
     * GitHub's heading anchor: lowercased, punctuation dropped, spaces turned into hyphens.
     */
    public static function slug(string $heading): string
    {
        $text = mb_strtolower(mb_trim($heading));
        $text = (string) preg_replace('/[^\p{L}\p{N}\s_-]/u', '', $text);

        return (string) preg_replace('/\s/u', '-', $text);
    }

    /**
     * @param list<string> $headings one file's heading texts, in document order
     *
     * @return list<string> the anchor of each, in the same order, with GitHub's -1, -2 suffixes for repeats
     */
    public static function headingAnchors(array $headings): array
    {
        $anchors = [];
        $seen = [];

        foreach ($headings as $heading) {
            $slug = self::slug($heading);
            $anchors[] = isset($seen[$slug]) ? $slug . '-' . $seen[$slug] : $slug;
            $seen[$slug] = ($seen[$slug] ?? 0) + 1;
        }

        return $anchors;
    }

    /**
     * @return list<string> the broken relative links in the markdown file at the path under the root, each as
     *                      "<target> (<reason>)"
     */
    public static function brokenLinks(string $root, string $file): array
    {
        $broken = [];
        $exactPaths = new CaseExactPaths();

        foreach (self::linkTargets((string) file_get_contents($root . '/' . $file)) as $target) {
            if (1 === preg_match('#^[a-z][a-z0-9+.-]*:#i', $target)) {
                continue;
            }

            [$path, $anchor] = array_pad(explode('#', $target, 2), 2, null);
            $resolved = '' === $path ? $root . '/' . $file : dirname($root . '/' . $file) . '/' . rawurldecode((string) $path);

            if (!$exactPaths->exists($resolved)) {
                $broken[] = "{$target} (no such file)";

                continue;
            }

            if (null !== $anchor && '' !== $anchor && str_ends_with($resolved, '.md') && !in_array(rawurldecode($anchor), self::anchors($resolved), true)) {
                $broken[] = "{$target} (no such heading)";
            }
        }

        return $broken;
    }

    /**
     * @return list<string> each repository path the content names in backticks that neither exists nor is ignored;
     *                      `vendor/` is ignored yet installed wherever the suite runs, so a path into it is checked
     */
    public static function missingPaths(string $content): array
    {
        $root = self::repositoryRoot();
        $missing = [];
        $exactPaths = new CaseExactPaths();

        preg_match_all('/`((?:packages|docs|\.claude|tests|vendor\/filament)\/[^`\s]*|CLAUDE\.md|composer\.json|package\.json|pnpm-workspace\.yaml|biome\.json|tsconfig\.base\.json)`/', $content, $matches);

        foreach (array_unique($matches[1]) as $path) {
            if (1 === preg_match('/[*{}<>$]|\.\.\./', $path) || $exactPaths->exists($root . '/' . mb_rtrim($path, '/')) || (!str_starts_with($path, 'vendor/') && self::isIgnored($path))) {
                continue;
            }

            $missing[] = $path;
        }

        return $missing;
    }

    /**
     * @return list<string> each `composer` or `pnpm` script the content names that its manifest does not define
     */
    public static function unknownScripts(string $content): array
    {
        $unknown = [];

        preg_match_all('/`composer ((?:test|format|docs)(?::[a-z-]+)?)\b/', $content, $composerNames);
        preg_match_all('/`pnpm ((?:test|format|build|watch|clean)(?::[a-z-]+)?)\b/', $content, $pnpmNames);

        foreach (array_unique($composerNames[1]) as $script) {
            if (!in_array($script, self::scripts('composer.json'), true)) {
                $unknown[] = "`composer {$script}` is not a script in composer.json";
            }
        }

        foreach (array_unique($pnpmNames[1]) as $script) {
            if (!in_array($script, self::scripts('package.json'), true)) {
                $unknown[] = "`pnpm {$script}` is not a script in package.json";
            }
        }

        return $unknown;
    }

    /**
     * @return list<string> the milestone labels in the content's prose, such as `M3` or `M7 · 5`
     */
    public static function milestoneLabels(string $content): array
    {
        preg_match_all('/\bM\d+(?:\s?·\s?\d+[a-z]?)?\b/u', self::prose($content), $matches);

        return array_values(array_unique($matches[0]));
    }

    /**
     * @return list<array-key> the script names the manifest at this repository path defines
     */
    public static function scripts(string $manifest): array
    {
        $decoded = json_decode((string) file_get_contents(self::repositoryRoot() . '/' . $manifest), true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) && is_array($decoded['scripts'] ?? null) ? array_keys($decoded['scripts']) : [];
    }

    /**
     * @return list<string> the destination of each inline link and image, as a CommonMark parser reads them, so a code
     *                      span or a fence never hides one nor shows one that is only an example
     */
    private static function linkTargets(string $content): array
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());

        $targets = [];

        foreach (new MarkdownParser($environment)->parse($content)->iterator() as $node) {
            if ($node instanceof Link || $node instanceof Image) {
                $targets[] = $node->getUrl();
            }
        }

        return $targets;
    }

    private static function withoutFences(string $content): string
    {
        return (string) preg_replace('/^(`{3,}|~{3,}).*?^\1/ms', '', $content);
    }

    /**
     * @return list<string> every anchor the file's headings produce, with GitHub's -1, -2 suffixes for repeats
     */
    private static function anchors(string $file): array
    {
        if (!isset(self::$anchors[$file])) {
            preg_match_all('/^#{1,6}\s+(.+?)\s*#*$/m', self::withoutFences((string) file_get_contents($file)), $matches);
            self::$anchors[$file] = self::headingAnchors($matches[1]);
        }

        return self::$anchors[$file];
    }
}

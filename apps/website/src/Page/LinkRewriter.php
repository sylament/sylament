<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;

/**
 * Turns a page's relative link to another page into its site URL: `docs/public/<path>.md` is `/docs/<path>/`,
 * and an `index.md` is its directory's URL; or into the URL of the target's Markdown copy, `/docs/<path>.md`.
 */
final class LinkRewriter
{
    /**
     * @param string $fromPath the linking page's path, relative to docs/public/ and without `.md`
     * @param int    $line     the link's line in the linking page's file, for the error
     */
    public function rewrite(string $href, string $fromPath, int $line): string
    {
        $target = $this->target($href, $fromPath, $line);

        if ($target === null) {
            return $href;
        }

        [$segments, $fragment] = $target;

        if (end($segments) === 'index') {
            array_pop($segments);
        }

        return '/docs/' . implode('/', $segments) . ($segments === [] ? '' : '/') . $fragment;
    }

    /**
     * The same link as the URL of its target's Markdown copy, which keeps an `index.md` under its own name.
     *
     * @param string $fromPath the linking page's path, relative to docs/public/ and without `.md`
     * @param int    $line     the link's line in the linking page's file, for the error
     */
    public function rewriteToMarkdown(string $href, string $fromPath, int $line): string
    {
        $target = $this->target($href, $fromPath, $line);

        if ($target === null) {
            return $href;
        }

        [$segments, $fragment] = $target;

        return '/docs/' . implode('/', $segments) . '.md' . $fragment;
    }

    /**
     * @return array{list<string>, string}|null the target page's path segments and its fragment with the `#`, or null for a link that names no page
     */
    private function target(string $href, string $fromPath, int $line): ?array
    {
        if (str_starts_with($href, '#') || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $href) === 1) {
            return null;
        }

        $parts = explode('#', $href, 2);
        $target = $parts[0];

        if (str_starts_with($target, '/') || ! str_ends_with($target, '.md')) {
            throw new CompileError($fromPath . '.md', $line, "the link {$href} is not a .md page in docs/public/");
        }

        $segments = explode('/', $fromPath);
        array_pop($segments);

        foreach (explode('/', mb_substr($target, 0, -3)) as $segment) {
            if ($segment === '..') {
                if ($segments === []) {
                    throw new CompileError($fromPath . '.md', $line, "the link {$href} leaves docs/public/");
                }

                array_pop($segments);
            } elseif ($segment !== '.' && $segment !== '') {
                $segments[] = $segment;
            }
        }

        return [$segments, isset($parts[1]) ? '#' . $parts[1] : ''];
    }
}

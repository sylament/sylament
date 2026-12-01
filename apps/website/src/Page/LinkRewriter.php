<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;

/**
 * Turns a page's relative link to another page into its site URL: `docs/public/<path>.md` is `/docs/<path>/`,
 * and an `index.md` is its directory's URL.
 */
final class LinkRewriter
{
    /**
     * @param string $fromPath the linking page's path, relative to docs/public/ and without `.md`
     * @param int    $line     the link's line in the linking page's file, for the error
     */
    public function rewrite(string $href, string $fromPath, int $line): string
    {
        if (str_starts_with($href, '#') || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $href) === 1) {
            return $href;
        }

        $parts = explode('#', $href, 2);
        $target = $parts[0];
        $fragment = $parts[1] ?? null;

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

        if (end($segments) === 'index') {
            array_pop($segments);
        }

        $url = '/docs/' . implode('/', $segments) . ($segments === [] ? '' : '/');

        return $fragment === null ? $url : $url . '#' . $fragment;
    }
}

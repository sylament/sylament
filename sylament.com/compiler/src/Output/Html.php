<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use LogicException;

/**
 * Prepares rendered HTML for a Markdown page.
 */
final class Html
{
    /**
     * A blank line ends a Markdown HTML block and turns the rest of the preview into paragraphs, so every
     * whitespace-only line goes; the content of a `<textarea>` or `<pre>` keeps its newlines as `&#10;`, which renders the same.
     */
    public static function collapseBlankLines(string $html): string
    {
        $parts = preg_split('#(<(textarea|pre)\b[^>]*>)(.*?)(</\2\s*>)#is', $html, flags: PREG_SPLIT_DELIM_CAPTURE)
            ?: throw new LogicException('Could not split the HTML at its <textarea> and <pre> elements.');
        $collapsed = '';

        // Each match adds its opening tag, the element's name, its content and its closing tag.
        foreach ($parts as $index => $part) {
            $collapsed .= match ($index % 5) {
                2 => '',
                3 => str_replace(["\r\n", "\n"], '&#10;', $part),
                default => self::withoutBlankLines($part),
            };
        }

        return $collapsed;
    }

    /**
     * UX's `live` controller is never registered on the docs site: a preview has no server to talk to.
     */
    public static function stripLiveController(string $html): string
    {
        return preg_replace_callback('/\sdata-controller="([^"]*)"/', static function (array $match): string {
            $controllers = array_filter(preg_split('/\s+/', $match[1], flags: PREG_SPLIT_NO_EMPTY) ?: [], static fn (string $controller): bool => $controller !== 'live');

            return $controllers === [] ? '' : ' data-controller="' . implode(' ', $controllers) . '"';
        }, $html) ?? throw new LogicException('Could not strip the live controller from the HTML.');
    }

    private static function withoutBlankLines(string $html): string
    {
        return preg_replace('/\n[ \t]*(?=\r?\n)/', '', $html) ?? throw new LogicException('Could not drop the blank lines from the HTML.');
    }
}

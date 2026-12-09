<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use Sylament\Website\Page\UtilityName;
use Sylament\Website\Page\UtilitySet;

/**
 * Writes what a `<UtilityInjection>` tag stands for: on the site a collapsed `<details>` holding an HTML
 * table, in the Markdown copy a plain table.
 */
final class UtilityInjectionTable
{
    /**
     * One HTML block of no blank line, and HTML throughout, because Markdown inside a `<details>` renders as
     * text unless a blank line precedes it, and a blank line would end the block.
     */
    public static function html(UtilitySet $set): string
    {
        $rows = implode("\n", array_map(
            static fn(UtilityName $name): string => sprintf('<tr><td><code>$%s</code></td><td><code>%s</code></td><td>%s</td></tr>', self::escape($name->name), self::escape($name->type), self::escape($name->description)),
            $set->names,
        ));

        return "<details class=\"sy-docs-utility-injection\">\n<summary>" . self::escape($set->title) . "</summary>\n<table>\n<thead>\n<tr><th>Name</th><th>Type</th><th>Description</th></tr>\n</thead>\n<tbody>\n{$rows}\n</tbody>\n</table>\n</details>";
    }

    /**
     * Every `|` of a cell is escaped, a code span's included: a table row splits at a bare pipe before it
     * reads a code span, so `?string|null` would otherwise become two cells.
     */
    public static function markdown(UtilitySet $set): string
    {
        $rows = implode("\n", array_map(
            static fn(UtilityName $name): string => sprintf('| `$%s` | `%s` | %s |', self::cell($name->name), self::cell($name->type), self::cell($name->description)),
            $set->names,
        ));

        return "{$set->title}:\n\n| Name | Type | Description |\n| --- | --- | --- |\n{$rows}";
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE);
    }

    private static function cell(string $text): string
    {
        return str_replace('|', '\|', preg_replace('/\s+/', ' ', $text) ?? $text);
    }
}

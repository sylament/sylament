<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use Closure;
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

        return "<details class=\"sy-docs-utility-injection\">\n<summary>" . self::heading($set, static fn(string $method): string => '<code>' . self::escape($method) . '()</code>', self::escape(...)) . "</summary>\n<table>\n<thead>\n<tr><th>Name</th><th>Type</th><th>Description</th></tr>\n</thead>\n<tbody>\n{$rows}\n</tbody>\n</table>\n</details>";
    }

    /**
     * A name and a type stay in code spans with only their `|` escaped, a code span's included: a table row
     * splits at a bare pipe before it reads a code span, so `?string|null` would otherwise become two cells.
     * A title and a description show their plain text, so each Markdown character of them is escaped.
     */
    public static function markdown(UtilitySet $set): string
    {
        $rows = implode("\n", array_map(
            static fn(UtilityName $name): string => sprintf('| `$%s` | `%s` | %s |', self::cell($name->name), self::cell($name->type), self::text($name->description)),
            $set->names,
        ));

        return self::heading($set, static fn(string $method): string => "`{$method}()`", self::text(...)) . ":\n\n| Name | Type | Description |\n| --- | --- | --- |\n{$rows}";
    }

    /**
     * The method of an extras replaces the set's title, since the table lists what that method's closure takes.
     *
     * @param Closure(string): string $method writes the method's name as code
     * @param Closure(string): string $title  writes the set's title as text
     */
    private static function heading(UtilitySet $set, Closure $method, Closure $title): string
    {
        return $set->method === null ? $title($set->title) : "Names the closure of {$method($set->method)} can take";
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE);
    }

    private static function cell(string $text): string
    {
        return str_replace('|', '\|', self::oneLine($text));
    }

    private static function text(string $text): string
    {
        return preg_replace('/[\\\\`*_\[\]<>|]/', '\\\\$0', self::oneLine($text)) ?? $text;
    }

    private static function oneLine(string $text): string
    {
        return preg_replace('/\s+/', ' ', $text) ?? $text;
    }
}

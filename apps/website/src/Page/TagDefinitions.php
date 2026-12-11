<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;

final class TagDefinitions
{
    private const string REQUIRED = 'required';

    private const string OPTIONAL = 'optional';

    private const string FLAG = 'flag';

    /**
     * Each tag a page may use, with its attributes: a required or optional non-empty value, or a bare flag.
     */
    private const array TAGS = [
        'Example' => ['name' => self::REQUIRED, 'record' => self::OPTIONAL, 'relationship' => self::OPTIONAL, 'page' => self::OPTIONAL, 'submit' => self::FLAG, 'no-preview' => self::FLAG],
        'UtilityInjection' => ['set' => self::REQUIRED, 'extras' => self::OPTIONAL],
    ];

    /**
     * Pairs of a tag's attributes that never go together: `no-preview` leaves no preview to submit, bind or
     * frame, and the query `record` sets would replace the relationship's.
     */
    private const array EXCLUSIVE = [
        'Example' => [['submit', 'no-preview'], ['record', 'no-preview'], ['relationship', 'no-preview'], ['page', 'no-preview'], ['record', 'relationship']],
    ];

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::TAGS);
    }

    public static function validate(Tag $tag, string $path): void
    {
        $attributes = self::attributesOf($tag->name) ?? throw new CompileError($path, $tag->line, "unknown tag <{$tag->name}>");

        foreach ($tag->attributes as $attribute => $value) {
            $kind = $attributes[$attribute] ?? throw new CompileError($path, $tag->line, "<{$tag->name}> has no attribute {$attribute}");

            if ($kind === self::FLAG && $value !== true) {
                throw new CompileError($path, $tag->line, "<{$tag->name}>'s {$attribute} takes no value");
            }
        }

        foreach (self::EXCLUSIVE[$tag->name] ?? [] as [$first, $second]) {
            if (isset($tag->attributes[$first], $tag->attributes[$second])) {
                throw new CompileError($path, $tag->line, "<{$tag->name}> takes {$first} or {$second}, never both");
            }
        }

        foreach ($attributes as $attribute => $kind) {
            if ($kind === self::FLAG || ($kind === self::OPTIONAL && ! isset($tag->attributes[$attribute]))) {
                continue;
            }

            $value = $tag->attributes[$attribute] ?? '';

            if (! is_string($value) || $value === '') {
                throw new CompileError($path, $tag->line, "<{$tag->name}> needs a non-empty {$attribute}");
            }
        }
    }

    /**
     * @return array<string, self::REQUIRED|self::OPTIONAL|self::FLAG>|null null for a tag no page may use
     */
    private static function attributesOf(string $tag): ?array
    {
        return self::TAGS[$tag] ?? null;
    }
}

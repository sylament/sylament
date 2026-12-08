<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;

final class TagDefinitions
{
    /**
     * Each tag a page may use, with its attributes: `true` marks a required non-empty value, `false` an optional bare flag.
     */
    private const array TAGS = [
        'Example' => ['name' => true, 'submit' => false, 'no-preview' => false],
    ];

    /**
     * Pairs of a tag's attributes that never go together: `no-preview` leaves no preview to submit.
     */
    private const array EXCLUSIVE = [
        'Example' => [['submit', 'no-preview']],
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
            $required = $attributes[$attribute] ?? throw new CompileError($path, $tag->line, "<{$tag->name}> has no attribute {$attribute}");

            if (! $required && $value !== true) {
                throw new CompileError($path, $tag->line, "<{$tag->name}>'s {$attribute} takes no value");
            }
        }

        foreach (self::EXCLUSIVE[$tag->name] ?? [] as [$first, $second]) {
            if (isset($tag->attributes[$first], $tag->attributes[$second])) {
                throw new CompileError($path, $tag->line, "<{$tag->name}> takes {$first} or {$second}, never both");
            }
        }

        foreach (array_keys(array_filter($attributes)) as $attribute) {
            $value = $tag->attributes[$attribute] ?? '';

            if (! is_string($value) || $value === '') {
                throw new CompileError($path, $tag->line, "<{$tag->name}> needs a non-empty {$attribute}");
            }
        }
    }

    /**
     * @return array<string, bool>|null null for a tag no page may use
     */
    private static function attributesOf(string $tag): ?array
    {
        return self::TAGS[$tag] ?? null;
    }
}

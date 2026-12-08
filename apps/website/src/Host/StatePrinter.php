<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use DateTimeInterface;
use ReflectionClass;
use UnitEnum;

/**
 * Prints a form's state as the PHP literals an application's code would read: a string in quotes, so
 * trimmed whitespace shows, and an enum case by the short class name the example imports.
 */
final class StatePrinter
{
    private const string INDENT = '    ';

    /**
     * Each level indents every line beneath it, so a crafted state's output would otherwise grow
     * with the square of its depth.
     */
    private const int MAX_DEPTH = 8;

    /**
     * @param array<array-key, mixed> $state
     */
    public function format(array $state): string
    {
        return $this->formatArray($state, depth: 0, inline: false);
    }

    /**
     * @param array<array-key, mixed> $array
     */
    private function formatArray(array $array, int $depth, bool $inline = true): string
    {
        if ($array === []) {
            return '[]';
        }

        if ($depth >= self::MAX_DEPTH) {
            return '[…]';
        }

        $isList = array_is_list($array);

        if ($inline && $isList && array_all($array, static fn(mixed $value): bool => ! is_array($value))) {
            return '[' . implode(', ', array_map(fn(mixed $value): string => $this->formatValue($value, $depth), $array)) . ']';
        }

        $indent = str_repeat(self::INDENT, $depth + 1);
        $lines = [];

        foreach ($array as $key => $value) {
            $lines[] = $indent . ($isList ? '' : $this->formatValue($key, $depth) . ' => ') . $this->formatValue($value, $depth + 1) . ',';
        }

        return "[\n" . implode("\n", $lines) . "\n" . str_repeat(self::INDENT, $depth) . ']';
    }

    private function formatValue(mixed $value, int $depth): string
    {
        return match (true) {
            is_array($value) => $this->formatArray($value, $depth),
            is_string($value) => $this->formatString($value),
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => var_export($value, true),
            $value instanceof UnitEnum => new ReflectionClass($value)->getShortName() . '::' . $value->name,
            $value instanceof DateTimeInterface => sprintf("new %s('%s')", new ReflectionClass($value)->getShortName(), $value->format('Y-m-d H:i:s')),
            is_object($value) => new ReflectionClass($value)->getShortName() . ' {…}',
            default => get_debug_type($value),
        };
    }

    private function formatString(string $value): string
    {
        if (strpbrk($value, "\n\r\t") === false) {
            return var_export($value, true);
        }

        return '"' . strtr($value, ['\\' => '\\\\', '"' => '\\"', '$' => '\\$', "\n" => '\\n', "\r" => '\\r', "\t" => '\\t']) . '"';
    }
}

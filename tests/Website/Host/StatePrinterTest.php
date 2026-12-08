<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Forms\DeliveryMode;
use Sylament\Tests\Fixtures\Forms\PlainSuit;
use Sylament\Website\Host\StatePrinter;

it('prints a state as PHP literals', function (array $state, string $printed): void {
    expect(new StatePrinter()->format($state))->toBe($printed);
})->with([
    'an empty state' => [[], '[]'],
    'a string, single-quoted' => [['username' => 'ada_l'], "[\n    'username' => 'ada_l',\n]"],
    'a quote and a backslash, escaped' => [['note' => 'it\'s \\ ok'], "[\n    'note' => 'it\\'s \\\\ ok',\n]"],
    'a newline or a tab, double-quoted' => [['message' => "two\nlines\t\"\$x\""], "[\n    'message' => \"two\\nlines\\t\\\"\\\$x\\\"\",\n]"],
    'numbers, booleans and null' => [
        ['quantity' => 1, 'price' => 9.5, 'rate' => 1.0, 'is_gift' => true, 'is_paid' => false, 'company' => null],
        "[\n    'quantity' => 1,\n    'price' => 9.5,\n    'rate' => 1.0,\n    'is_gift' => true,\n    'is_paid' => false,\n    'company' => null,\n]",
    ],
    'an enum case, by its short class name' => [['mode' => DeliveryMode::Express, 'suit' => PlainSuit::Hearts], "[\n    'mode' => DeliveryMode::Express,\n    'suit' => PlainSuit::Hearts,\n]"],
    'a list of leaves, on one line' => [['tags' => ['bug', 'docs'], 'modes' => [DeliveryMode::Standard]], "[\n    'tags' => ['bug', 'docs'],\n    'modes' => [DeliveryMode::Standard],\n]"],
    'an empty list' => [['tags' => []], "[\n    'tags' => [],\n]"],
    'a list of maps, one entry per line' => [
        ['items' => [['sku' => 'A1', 'quantity' => 2]]],
        "[\n    'items' => [\n        [\n            'sku' => 'A1',\n            'quantity' => 2,\n        ],\n    ],\n]",
    ],
    'a map with integer keys, keyed' => [['options' => [3 => 'x']], "[\n    'options' => [\n        3 => 'x',\n    ],\n]"],
    'a date' => [['published_at' => new DateTimeImmutable('2026-12-08 10:30:00')], "[\n    'published_at' => new DateTimeImmutable('2026-12-08 10:30:00'),\n]"],
    'any other object, by its short class name' => [['author' => new stdClass()], "[\n    'author' => stdClass {…},\n]"],
]);

it('prints an array past eight levels of nesting as […], so a crafted state cannot grow the response by the square of its depth', function (): void {
    $state = 'leaf';

    for ($level = 0; $level < 500; $level++) {
        $state = ['a' => $state];
    }

    $printed = new StatePrinter()->format($state);

    expect($printed)->toContain("'a' => […],")
        ->and(mb_substr_count($printed, "\n"))->toBe(16)
        ->and(mb_strlen($printed))->toBeLessThan(500);
});

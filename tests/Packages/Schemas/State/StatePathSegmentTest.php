<?php

declare(strict_types=1);

use Sylament\Schemas\State\StatePathSegment;

it('takes a segment for safe when it cannot break out of a state path', function (string|int $segment, bool $isSafe): void {
    expect(StatePathSegment::isSafe($segment))->toBe($isSafe);
})->with([
    'an integer' => [3, true],
    'a uuid' => ['6f1c0a52-7d3e-4b0e-9a5e-2f6f0f4f9b1d', true],
    'a key with its padding' => ['record=AbC_9~+@==', true],
    'a name in another script' => ['žluťoučký名前', true],
    'a dot' => ['a.b', false],
    'a quote' => ["a'b", false],
    'a space' => ['a b', false],
    'an empty string' => ['', false],
    'a newline at the end' => ["a\n", false],
    'bytes that are no text' => ["\xFF", false],
]);

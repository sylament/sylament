<?php

declare(strict_types=1);

use Sylament\Website\CompileError;
use Sylament\Website\Page\AlertConverter;

it('turns a GitHub tip into a Starlight aside', function (): void {
    expect(new AlertConverter()->convert("> [!TIP]\n> Use it."))->toBe(":::tip\nUse it.\n:::");
});

it('maps each GitHub alert to its Starlight aside', function (string $alert, string $aside): void {
    expect(new AlertConverter()->convert("Before.\n\n> [!{$alert}]\n> One.\n>\n> Two.\n\nAfter.\n"))
        ->toBe("Before.\n\n:::{$aside}\nOne.\n\nTwo.\n:::\n\nAfter.\n");
})->with([
    ['NOTE', 'note'],
    ['IMPORTANT', 'note'],
    ['WARNING', 'caution'],
    ['CAUTION', 'danger'],
]);

it('leaves an alert inside a code fence alone', function (): void {
    $markdown = "````md\n> [!NOTE]\n> Shown as source.\n```\nstill inside\n````\n";

    expect(new AlertConverter()->convert($markdown))->toBe($markdown);
});

it('accepts the marker and body behind one to three spaces and a lowercase type', function (string $source): void {
    expect(new AlertConverter()->convert($source))->toBe(":::tip\nUse it.\n:::");
})->with([
    'one space' => [" > [!TIP]\n > Use it."],
    'three spaces' => ["   > [!TIP]\n   > Use it."],
    'lowercase' => ["> [!tip]\n> Use it."],
    'mixed case' => ["> [!Tip]\n> Use it."],
    'no space after the marker' => [">[!TIP]\n>Use it."],
]);

it('takes a lazy continuation line into the alert', function (): void {
    expect(new AlertConverter()->convert("> [!NOTE]\n> First line\nlazy line\n\nAfter."))
        ->toBe(":::note\nFirst line\nlazy line\n:::\n\nAfter.");
});

it('ends the alert where a lazy line cannot continue it', function (string $next): void {
    expect(new AlertConverter()->convert("> [!NOTE]\n> First line\n{$next}"))
        ->toBe(":::note\nFirst line\n:::\n{$next}");
})->with([
    'a heading' => ['# Heading'],
    'a list item' => ['- item'],
    'a fence' => ['```php'],
    'a thematic break' => ['---'],
]);

it('does not continue lazily after a blank quote line', function (): void {
    expect(new AlertConverter()->convert("> [!NOTE]\n> One\n>\nTwo"))
        ->toBe(":::note\nOne\n\n:::\nTwo");
});

it('does not turn a fourth-space-indented marker into an alert', function (): void {
    $markdown = "    > [!NOTE]\n    > Code.";

    expect(new AlertConverter()->convert($markdown))->toBe($markdown);
});

it('refuses a marker that is no alert on GitHub', function (string $source, int $line, string $message): void {
    expect(fn() => new AlertConverter()->refuse($source, 'forms/x.md', 10))
        ->toThrow(CompileError::class, "forms/x.md:{$line}: {$message}");
})->with([
    'an unknown type' => ["Intro.\n\n> [!INFO]\n> Text.", 12, '[!INFO] is no GitHub alert type; use one of NOTE, TIP, IMPORTANT, WARNING, CAUTION'],
    'text after the marker' => ["> [!note] Text on the line.", 10, 'write [!note] alone on its line'],
]);

it('lets a well-formed alert and an ordinary quote pass the refusal', function (): void {
    new AlertConverter()->refuse("> [!TIP]\n> Fine.\n\n> A quote with [!x] inside.\n", 'forms/x.md', 1);

    expect(true)->toBeTrue();
});

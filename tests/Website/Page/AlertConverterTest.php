<?php

declare(strict_types=1);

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

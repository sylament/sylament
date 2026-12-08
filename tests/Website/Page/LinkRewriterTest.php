<?php

declare(strict_types=1);

use Sylament\Website\CompileError;
use Sylament\Website\Page\LinkRewriter;

it('turns a relative page link into its site URL', function (string $href, string $fromPath, string $url): void {
    expect(new LinkRewriter()->rewrite($href, $fromPath, 7))->toBe($url);
})->with([
    'a sibling page with a fragment' => ['select.md#options', 'forms/text-input', '/docs/forms/select/#options'],
    'a section index' => ['../tables/index.md', 'forms/text-input', '/docs/tables/'],
    'the root index' => ['../index.md', 'forms/text-input', '/docs/'],
]);

it("turns a relative page link into the URL of its target's Markdown copy, an index under its own name", function (string $href, string $fromPath, string $url): void {
    expect(new LinkRewriter()->rewriteToMarkdown($href, $fromPath, 7))->toBe($url);
})->with([
    'a sibling page with a fragment' => ['select.md#options', 'forms/text-input', '/docs/forms/select.md#options'],
    'a section index' => ['../tables/index.md', 'forms/text-input', '/docs/tables/index.md'],
    'the root index' => ['../index.md', 'forms/text-input', '/docs/index.md'],
]);

it('passes an absolute URL and a fragment through', function (string $href): void {
    expect(new LinkRewriter()->rewrite($href, 'forms/text-input', 7))->toBe($href)
        ->and(new LinkRewriter()->rewriteToMarkdown($href, 'forms/text-input', 7))->toBe($href);
})->with([
    'https' => 'https://symfony.com/doc',
    'mailto' => 'mailto:team@example.com',
    'a fragment' => '#options',
]);

it('refuses a link out of docs/public', function (): void {
    expect(fn(): string => new LinkRewriter()->rewrite('../../README.md', 'forms/text-input', 7))
        ->toThrow(CompileError::class, 'forms/text-input.md:7: the link ../../README.md leaves docs/public/');
});

it('refuses a relative link to anything but a page', function (): void {
    expect(fn(): string => new LinkRewriter()->rewrite('logo.svg', 'forms/text-input', 7))
        ->toThrow(CompileError::class, 'forms/text-input.md:7: the link logo.svg is not a .md page in docs/public/')
        ->and(fn(): string => new LinkRewriter()->rewriteToMarkdown('logo.svg', 'forms/text-input', 7))
        ->toThrow(CompileError::class, 'forms/text-input.md:7: the link logo.svg is not a .md page in docs/public/');
});

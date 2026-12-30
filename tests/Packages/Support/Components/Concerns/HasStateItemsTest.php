<?php

declare(strict_types=1);

use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\TextColumn;
use Symfony\Component\DomCrawler\Crawler;

it("draws and links the items of a column whose own `getStateItems()` answers only what each shows", function (): void {
    $text = new class extends TextColumn {
        public function getStateItems(): array
        {
            return array_map(static fn(mixed $tag): array => ['state' => $tag, 'content' => mb_strtoupper((string) $tag)], $this->getWrappedState());
        }
    };
    $image = new class extends ImageColumn {
        public function getStateItems(): array
        {
            return array_map(static fn(mixed $tag): array => ['state' => $tag, 'url' => "https://img.example.com/{$tag}.png", 'alt' => $tag], $this->getWrappedState());
        }
    };
    $links = fn(TextColumn|ImageColumn $column): array => $this->renderViewComponent($column->name('tags')->record(['tags' => ['oak', 'ash']])->url(fn(string $state): string => "/tags/{$state}"))
        ->filter('a')->each(static fn(Crawler $link): array => [$link->text(), $link->attr('href'), $link->filter('img')->count()]);

    expect($links($text))->toBe([['OAK', '/tags/oak', 0], ['ASH', '/tags/ash', 0]])
        ->and($links($image))->toBe([['', '/tags/oak', 1], ['', '/tags/ash', 1]]);
});

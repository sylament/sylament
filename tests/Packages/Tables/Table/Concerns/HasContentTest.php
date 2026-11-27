<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Tables\ContentLarderJarTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it('renders the content template over the records in place of the records table, and the content footer over the records and the columns', function (): void {
    $this->seed(new LarderJar('Quince'), new LarderJar('Plum'));

    $crawler = $this->createLiveComponent(ContentLarderJarTable::class)->render()->crawler();

    expect($crawler->filter('.fixture-content li')->each(static fn (Crawler $item): string => $item->text()))->toBe(['Plum', 'Quince'])
        ->and($crawler)->toContainElement('.fixture-content-footer', '2 jars in 2 columns on the top shelf')
        ->and($crawler->filter(Selectors::TABLE))->toHaveCount(0)
        ->and($crawler->filter(Selectors::EMPTY_STATE))->toHaveCount(0);
});

it('shows the empty state and neither the content nor its footer while no record exists', function (): void {
    $crawler = $this->createLiveComponent(ContentLarderJarTable::class)->render()->crawler();

    expect($crawler->filter(Selectors::EMPTY_STATE))->toHaveCount(1)
        ->and($crawler->filter('.fixture-content, .fixture-content-footer'))->toHaveCount(0);
});

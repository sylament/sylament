<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Tables\HeadedLarderJarTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Sylament\Tests\Fixtures\Tables\TranslatedLarderJarTable;

it('renders the heading and the description in the header band', function (): void {
    $crawler = $this->createLiveComponent(HeadedLarderJarTable::class)->render()->crawler();

    expect($crawler)->toContainElement(Selectors::HEADER . ' h2', 'Larder jars')
        ->and($crawler)->toContainElement(Selectors::HEADER . ' p', 'The jars on the shelf');
});

it('renders a heading and a description given as messages in their translation', function (): void {
    $crawler = $this->createLiveComponent(TranslatedLarderJarTable::class)->render()->crawler();

    expect($crawler)->toContainElement(Selectors::HEADER . ' h2', 'Jars (translated)')
        ->and($crawler)->toContainElement(Selectors::HEADER . ' p', 'On the shelf (translated)');
});

it('renders a header template in place of the heading, the description and the header actions', function (): void {
    $crawler = $this->createLiveComponent(HeadedLarderJarTable::class, ['templatedHeader' => true])->render()->crawler();

    expect($crawler)->toContainElement('.sy-ta-ctn .fixture-table-header', 'The whole shelf')
        ->and($crawler->filter(Selectors::HEADER))->toHaveCount(0)
        ->and($crawler->filter('h2'))->toHaveCount(0);
});

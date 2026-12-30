<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Tables\ColumnChromeTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Sylament\Tests\Fixtures\Tables\TranslatedLarderJarTable;

it('titles its header cell with its header tooltip, as plain text', function (): void {
    $crawler = $this->createLiveComponent(ColumnChromeTable::class)->render()->crawler();

    expect($crawler->filter(Selectors::headerCell('name'))->attr('title'))->toBe('Header tip')
        ->and($crawler->filter(Selectors::headerCell('released-at'))->attr('title'))->toBeNull();
});

it('titles its header cell with a header tooltip given as a message in its translation', function (): void {
    $this->seed(new LarderJar('Plum'));

    $crawler = $this->createLiveComponent(TranslatedLarderJarTable::class)->render()->crawler();

    expect($crawler->filter(Selectors::headerCell('label'))->attr('title'))->toBe('Jar names (translated)');
});

<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages\DeskPage;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Archive\ShelfResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\LedgerResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\ResourcesExtra\ExtraResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Beta\Pages\BetaPage;

it('lists the classes under a namespace in the order it was given them, sub-namespaces included', function (): void {
    $components = new DiscoverableComponents(resources: [ShelfResource::class, LedgerResource::class, ExtraResource::class], pages: [DeskPage::class, BetaPage::class]);

    expect($components->getResources('Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources'))->toBe([ShelfResource::class, LedgerResource::class])
        ->and($components->getResources('Sylament\Tests\Fixtures\Panels\Discovery\Alpha'))->toBe([ShelfResource::class, LedgerResource::class, ExtraResource::class])
        ->and($components->getPages('Sylament\Tests\Fixtures\Panels\Discovery\Alpha'))->toBe([DeskPage::class])
        ->and($components->getPages('Sylament\Tests\Fixtures\Panels\Discovery\Beta\Pages'))->toBe([BetaPage::class]);
});

it('matches a namespace as a prefix of whole segments, case-insensitively', function (): void {
    $components = new DiscoverableComponents(resources: [LedgerResource::class, ExtraResource::class], pages: []);

    expect($components->getResources('sylament\tests\fixtures\panels\discovery\ALPHA\resources'))->toBe([LedgerResource::class])
        ->and($components->getResources('Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resource'))->toBe([])
        ->and($components->getResources(LedgerResource::class))->toBe([])
        ->and($components->getResources(''))->toBe([]);
});

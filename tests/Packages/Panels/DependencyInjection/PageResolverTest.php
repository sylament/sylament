<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Panels\Pages\DecoratedTrellisJournalPage;
use Sylament\Tests\Fixtures\Panels\Pages\TrellisJournalPage;
use Sylament\Tests\Fixtures\Panels\Resources\GardenResource;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\DecoratedEditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;

it('hands a fresh unmounted page with its services set', function (): void {
    $resolver = $this::getContainer()->get(PageResolver::class);
    $page = $resolver->get(EditGarden::class);

    expect($page)->toBeInstanceOf(EditGarden::class)
        ->not->toBe($resolver->get(EditGarden::class))
        ->and($page->hasRecord())->toBeFalse()
        ->and($page->getResourceInstance())->toBeInstanceOf(GardenResource::class);
});

it('answers for a decorated page with its decorator', function (): void {
    $this::bootKernel(['environment' => 'decorated_components']);
    $resolver = $this::getContainer()->get(PageResolver::class);

    expect($resolver->get(TrellisJournalPage::class))->toBeInstanceOf(DecoratedTrellisJournalPage::class)
        ->and($resolver->get(EditGarden::class))->toBeInstanceOf(DecoratedEditGarden::class);
});

it('refuses an unregistered class', function (): void {
    expect(fn(): Page => $this::getContainer()->get(PageResolver::class)->get(Page::class))->toThrow(
        LogicException::class,
        sprintf('The page class "%s" is not a registered service, so its gate cannot be asked on an instance.', Page::class),
    );
});

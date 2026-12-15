<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The `decorated_components` environment's replacement of the {@see TrellisJournalPage}, by its own attribute, keeping its slug.
 */
#[When(env: 'decorated_components')]
#[AsDecorator(decorates: TrellisJournalPage::class)]
#[AsLiveComponent]
final class DecoratedTrellisJournalPage extends TrellisJournalPage
{
    protected static ?string $slug = 'trellis-journal';
}

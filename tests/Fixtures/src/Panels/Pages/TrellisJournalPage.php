<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A plain page whose band lists itself, which the `decorated_components` environment decorates with {@see DecoratedTrellisJournalPage}.
 */
#[AsLiveComponent]
class TrellisJournalPage extends Page
{
    protected static ?string $slug = 'trellis-journal';

    protected static ?string $navigationLabel = 'Journal';

    public function getSubNavigation(): array
    {
        return $this->generateNavigationItems([self::class]);
    }
}

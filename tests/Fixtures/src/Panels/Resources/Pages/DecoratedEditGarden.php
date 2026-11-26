<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Pages;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The garden's edit page under another heading; the `decorated_components` environment decorates {@see EditGarden} with it.
 */
#[AsLiveComponent]
final class DecoratedEditGarden extends EditGarden
{
    public function getTitle(): string
    {
        return 'Decorated garden';
    }
}

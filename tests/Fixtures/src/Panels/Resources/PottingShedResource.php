<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListArbours;

/**
 * A resource with an index page that opts out of navigation, which the `decorated_components` environment decorates with
 * {@see DecoratedPottingShedResource}; the index is the arbour list's own, since only whether the resource is listed is read.
 */
class PottingShedResource extends Resource
{
    protected static ?string $recordClass = Garden::class;

    protected static bool $shouldRegisterNavigation = false;

    public function getPages(): array
    {
        return ['index' => ListArbours::route('/')];
    }
}

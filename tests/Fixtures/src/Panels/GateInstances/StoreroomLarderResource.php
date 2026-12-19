<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListStockedLarders;

/**
 * A larder titled by its name, the parent the storeroom's bins nest under; the index is the stocked larder list's own,
 * since only its URL is read.
 */
final class StoreroomLarderResource extends Resource
{
    protected static ?string $recordClass = Larder::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'larders';

    protected static bool $shouldRegisterNavigation = false;

    public function getPages(): array
    {
        return [
            'index' => ListStockedLarders::route('/'),
        ];
    }
}

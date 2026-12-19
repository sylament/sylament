<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers\Larders;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Larder;

/**
 * Larders, the parent their bins nest under, whose resource refuses to view a larder named "Sealed" on top of the
 * voters' answer, which no voter gives.
 */
final class SealableLarderResource extends Resource
{
    public const string SEALED = 'Sealed';

    protected static ?string $recordClass = Larder::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'larders';

    public function getPages(): array
    {
        return [
            'index' => ListLarders::route('/'),
        ];
    }

    public function canView(object $record): bool
    {
        return $record instanceof Larder && $record->name !== self::SEALED && parent::canView($record);
    }
}

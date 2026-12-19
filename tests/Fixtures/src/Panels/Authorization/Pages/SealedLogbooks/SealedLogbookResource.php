<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\SealedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks whose resource skips authorization yet refuses to view or to edit a logbook titled "Sealed", their folios
 * managed on a page of their own through the sealing folio resource.
 */
final class SealedLogbookResource extends TitledResource
{
    public const string SEALED = 'Sealed';

    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'sealed-logbooks';

    protected static bool $shouldSkipAuthorization = true;

    public function canView(object $record): bool
    {
        return $record instanceof Logbook && $record->title !== self::SEALED && parent::canView($record);
    }

    public function canEdit(object $record): bool
    {
        return $record instanceof Logbook && $record->title !== self::SEALED && parent::canEdit($record);
    }

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'folios' => ManageFolios::route('/{record}/folios'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks that search for nothing, as the parent of a nested folio resource, open to every user.
 */
final class HushedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'hushed-logbooks';

    protected static bool $isGloballySearchable = false;

    public function getPages(): array
    {
        return [
            'index' => ListHushedLogbooks::route('/'),
        ];
    }
}

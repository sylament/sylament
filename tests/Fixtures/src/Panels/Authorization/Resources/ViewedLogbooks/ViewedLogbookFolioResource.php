<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\Pages\ListFolios;

/**
 * The folios of one of the viewed logbooks, nested under it, with a list page.
 */
final class ViewedLogbookFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static ?string $parentResource = ViewedLogbookResource::class;

    protected static ?string $slug = 'folios';

    public function getPages(): array
    {
        return [
            'index' => ListFolios::route('/'),
        ];
    }
}

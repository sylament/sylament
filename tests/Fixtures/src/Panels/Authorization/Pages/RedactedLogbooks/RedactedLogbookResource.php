<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\RedactedLogbooks;

use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks with a list page, a custom record page under `view` and an edit page, whose record pages share a band listing
 * both, and whose resource's `canView()` override allows every logbook, though a voter refuses to view the one titled
 * "Redacted".
 */
final class RedactedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'redacted-logbooks';

    public function canView(object $record): bool
    {
        return true;
    }

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'view' => ViewLogbook::route('/{record}'),
            'edit' => EditLogbook::route('/{record}/edit'),
        ];
    }

    public function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([ViewLogbook::class, EditLogbook::class]);
    }
}

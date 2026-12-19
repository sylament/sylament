<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\BandedDossiers;

use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Banded dossiers whose resource overrides `canEdit()` to allow every dossier, which the edit response honors only to
 * deny, so the voters' refusal of `update` still stands there.
 */
final class LenientDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'lenient-dossiers';

    public function canEdit(object $record): bool
    {
        return true;
    }

    public function getPages(): array
    {
        return [
            'index' => ListLenientDossiers::route('/'),
            'view' => ViewLenientDossier::route('/{record}'),
            'edit' => EditLenientDossier::route('/{record}/edit'),
        ];
    }

    public function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([ViewLenientDossier::class, EditLenientDossier::class]);
    }
}

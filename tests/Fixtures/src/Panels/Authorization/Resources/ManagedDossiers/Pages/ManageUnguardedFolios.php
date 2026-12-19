<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages;

use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\GuardedFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\ManagedDossierResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A dossier's folios as the guarded resource speaks for them, under a page that skips authorization.
 */
#[AsLiveComponent]
final class ManageUnguardedFolios extends ManageRelatedRecords
{
    protected static string $resource = ManagedDossierResource::class;

    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = GuardedFolioResource::class;

    protected static bool $shouldSkipAuthorization = true;
}

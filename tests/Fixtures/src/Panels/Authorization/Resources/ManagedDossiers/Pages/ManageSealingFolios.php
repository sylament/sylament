<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\Pages;

use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\ManagedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A dossier's folios as the sealing resource speaks for them, under a page that demands a voter's answer for anything
 * else and asks the attach and detach abilities its relation actions skip by default.
 */
#[AsLiveComponent]
final class ManageSealingFolios extends ManageRelatedRecords
{
    protected static string $resource = ManagedDossierResource::class;

    protected static string $relationship = 'folios';

    protected static ?string $relatedResource = SealingFolioResource::class;

    protected static bool $shouldCheckPolicyExistence = false;

    protected function getAttachAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponse('attach');
    }

    protected function getDetachAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponse('detach', $record);
    }
}

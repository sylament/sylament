<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\HandedDossiers;

use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Records its `authorizeAccess()` hook and its fill hooks in the request's {@see HookLog}.
 */
#[AsLiveComponent]
final class CreateDossier extends CreateRecord
{
    protected static string $resource = HandedDossierResource::class;

    public function __construct(
        private readonly HookLog $hookLog,
    ) {}

    protected function authorizeAccess(): void
    {
        $this->hookLog->record('authorizeAccess');

        parent::authorizeAccess();
    }

    protected function beforeFill(): void
    {
        $this->hookLog->record('beforeFill');
    }

    protected function afterFill(): void
    {
        $this->hookLog->record('afterFill');
    }
}

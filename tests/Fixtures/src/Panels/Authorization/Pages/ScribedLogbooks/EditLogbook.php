<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ScribedLogbooks;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * The edit page, with an heir the client writes, whose `onUpdated` hook hands the logbook to them in memory, after the
 * page's access check and before any action runs.
 */
#[AsLiveComponent]
final class EditLogbook extends EditRecord
{
    #[LiveProp(writable: true, onUpdated: 'handOver')]
    public string $heir = '';

    protected static string $resource = ScribedLogbookResource::class;

    public function handOver(): void
    {
        $logbook = $this->getRecord();

        if ($logbook instanceof Logbook) {
            $logbook->owner = $this->heir;
        }
    }
}

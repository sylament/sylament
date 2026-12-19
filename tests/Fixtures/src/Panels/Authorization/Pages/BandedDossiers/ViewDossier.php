<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\BandedDossiers;

use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Resources\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A custom record page, registered under `view` as `ViewRecord` (not ported) would be.
 */
#[AsLiveComponent]
final class ViewDossier extends Page
{
    use InteractsWithRecord;

    protected static string $resource = BandedDossierResource::class;

    /**
     * @param array<string, string> $parentRecords
     */
    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);
    }
}

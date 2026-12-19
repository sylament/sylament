<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\Pages;

use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\ViewedLogbookResource;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A custom record page, registered under `view` as `ViewRecord` (not ported) would be.
 */
#[AsLiveComponent]
final class ViewLogbook extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ViewedLogbookResource::class;

    /**
     * @param array<string, string> $parentRecords
     */
    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);
    }
}

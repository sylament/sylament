<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * A custom record page of a logbook, with a note the client writes, whose `onUpdated` hook it logs.
 */
abstract class NotedLogbookPage extends Page
{
    use InteractsWithRecord;

    #[LiveProp(writable: true, onUpdated: 'updatedNote')]
    public string $note = '';

    protected static string $resource = NotedLogbookResource::class;

    public function __construct(
        private readonly HookLog $hookLog,
    ) {}

    /**
     * @param array<string, string> $parentRecords
     */
    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);
    }

    public function updatedNote(): void
    {
        $this->hookLog->record('updatedNote');
    }
}

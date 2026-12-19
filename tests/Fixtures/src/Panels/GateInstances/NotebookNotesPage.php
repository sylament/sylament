<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Tests\Fixtures\Entity\Article;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A second record page of a notebook, which its gate opens for any article but one titled "Sealed".
 */
#[AsLiveComponent]
final class NotebookNotesPage extends EditRecord
{
    protected static string $resource = NotebookResource::class;

    protected static ?string $navigationLabel = 'Notes';

    /**
     * @param array<string, mixed> $parameters
     */
    public function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof Article && $record->title !== 'Sealed';
    }
}

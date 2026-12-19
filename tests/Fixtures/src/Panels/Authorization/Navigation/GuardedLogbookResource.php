<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Logbooks that search for nothing, as the parent of a nested folio resource, whose resource demands that a voter answer, so its ancestor refuses the signed-in user.
 */
final class GuardedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'guarded-logbooks';

    protected static bool $isGloballySearchable = false;

    protected static bool $shouldCheckPolicyExistence = false;

    public function getPages(): array
    {
        return [
            'index' => ListGuardedLogbooks::route('/'),
        ];
    }
}

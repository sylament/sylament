<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Folios whose resource skips authorization, so a manager speaking through it shows them to a user the folio voter
 * refuses `viewAny`.
 */
final class UnguardedFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static bool $shouldSkipAuthorization = true;
}

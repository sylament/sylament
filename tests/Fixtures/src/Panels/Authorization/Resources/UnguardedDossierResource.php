<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources;

use Sylament\Tests\Fixtures\Entity\Dossier;

/**
 * Dossiers whose resource skips authorization, so it allows what the dossier voter refuses.
 */
final class UnguardedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static bool $shouldSkipAuthorization = true;
}

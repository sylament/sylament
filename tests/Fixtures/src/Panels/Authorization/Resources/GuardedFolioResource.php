<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Resources;

use Sylament\Tests\Fixtures\Entity\Folio;

/**
 * Folios whose resource demands that a voter answer, so an ability on a folio, which no voter answers, takes Symfony's
 * denial.
 */
final class GuardedFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    protected static bool $shouldCheckPolicyExistence = false;
}

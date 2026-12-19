<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

/**
 * An ability named by a pure enum, which a resource asks by its case's name.
 */
enum DossierChore
{
    case archive;
}

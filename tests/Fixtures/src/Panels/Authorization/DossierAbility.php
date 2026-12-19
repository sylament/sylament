<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

/**
 * An ability named by a backed enum, which a resource asks by its value.
 */
enum DossierAbility: string
{
    case Archive = 'archive';
}

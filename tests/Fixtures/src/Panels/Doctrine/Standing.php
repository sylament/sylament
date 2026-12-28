<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Doctrine;

/**
 * What {@see StandingType} answers for a column that declares no `enumType`.
 */
enum Standing: string
{
    case Good = 'good';
    case Overdue = 'overdue';
}

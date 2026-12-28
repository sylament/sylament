<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

enum ResidentRole: string
{
    case Tenant = 'tenant';
    case Owner = 'owner';
}

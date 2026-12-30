<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\SecondaryEntity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A record with a boolean column, mapped by the `secondary` manager only.
 */
#[ORM\Entity]
class Dome
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    public function __construct(
        #[ORM\Column]
        public bool $open = false,
    ) {}
}

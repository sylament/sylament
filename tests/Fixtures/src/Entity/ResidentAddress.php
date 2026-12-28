<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * The readonly embeddable a {@see Resident} lives at, mapped as `address.street`: a change replaces it whole.
 */
#[ORM\Embeddable]
final readonly class ResidentAddress
{
    public function __construct(
        #[ORM\Column]
        public string $street,
    ) {}
}

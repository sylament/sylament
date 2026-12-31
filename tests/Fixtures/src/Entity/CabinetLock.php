<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The to-one record a {@see Cabinet} may have: a kind and an array column.
 */
#[ORM\Entity]
class CabinetLock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        #[ORM\Column(length: 32, nullable: true)]
        public ?string $kind = null,
        #[ORM\Column(type: Types::JSON)]
        public array $details = [],
    ) {}
}

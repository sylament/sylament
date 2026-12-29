<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An item of {@see Cabinet::$drawers}: a label and an array column.
 */
#[ORM\Entity]
class CabinetDrawer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\ManyToOne(inversedBy: 'drawers')]
    public ?Cabinet $cabinet = null;

    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        #[ORM\Column(length: 32)]
        public string $label = '',
        #[ORM\Column(type: Types::JSON)]
        public array $details = [],
    ) {}
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class PosterLabel
{
    public function __construct(
        #[ORM\Column(nullable: true)]
        public ?string $logo = null,
    ) {}
}

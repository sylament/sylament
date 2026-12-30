<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A print with a scan of its proof, a field its parent class does not have.
 */
#[ORM\Entity]
class PosterProof extends PosterPrint
{
    #[ORM\Column(nullable: true)]
    public ?string $scan = null;
}

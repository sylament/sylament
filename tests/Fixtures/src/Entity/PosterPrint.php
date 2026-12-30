<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class PosterPrint
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\ManyToOne(inversedBy: 'prints')]
    public ?Poster $poster = null;

    public function __construct(
        #[ORM\Column(nullable: true)]
        public ?string $image = null,
    ) {}
}

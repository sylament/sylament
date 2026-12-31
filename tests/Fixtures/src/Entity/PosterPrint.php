<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'kind', type: 'string', length: 16)]
#[ORM\DiscriminatorMap(['print' => PosterPrint::class, 'proof' => PosterProof::class])]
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

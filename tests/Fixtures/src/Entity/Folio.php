<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * The child of the panels' authorization family, owned by the user `owner` names, hanging under a dossier, a logbook or
 * an atlas.
 */
#[ORM\Entity]
class Folio
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\ManyToOne(inversedBy: 'folios')]
    public ?Dossier $dossier = null;

    #[ORM\ManyToOne(inversedBy: 'folios')]
    public ?Logbook $logbook = null;

    #[ORM\ManyToOne(inversedBy: 'folios')]
    public ?Atlas $atlas = null;

    #[ORM\Column]
    public int $position = 0;

    public function __construct(
        #[ORM\Column]
        public string $title = '',
        #[ORM\Column]
        public string $owner = '',
    ) {}
}

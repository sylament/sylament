<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * A parent of the panels' authorization family, owned by the user `owner` names, with the folios hanging under it.
 */
#[ORM\Entity]
class Dossier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    /**
     * @var Collection<int, Folio>
     */
    #[ORM\OneToMany(targetEntity: Folio::class, mappedBy: 'dossier')]
    public Collection $folios;

    public function __construct(
        #[ORM\Column]
        public string $title = '',
        #[ORM\Column]
        public string $owner = '',
    ) {
        $this->folios = new ArrayCollection();
    }
}

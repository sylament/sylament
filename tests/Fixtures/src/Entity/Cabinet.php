<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use SortDirection;

/**
 * An owner with an array column of its own, a to-one {@see CabinetLock} and an orphan-removing collection of
 * {@see CabinetDrawer}s, each with an array column too, so a form can map some keys of an array and leave the others
 * alone, on a record, on its related record and on its items.
 */
#[ORM\Entity]
class Cabinet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    /**
     * @var Collection<int, CabinetDrawer>
     */
    #[ORM\OneToMany(targetEntity: CabinetDrawer::class, mappedBy: 'cabinet', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => SortDirection::Ascending])]
    public Collection $drawers;

    #[ORM\OneToOne(cascade: ['persist'])]
    public ?CabinetLock $lock = null;

    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        #[ORM\Column(type: Types::JSON)]
        public array $details = [],
    ) {
        $this->drawers = new ArrayCollection();
    }

    public function addDrawer(CabinetDrawer $drawer): void
    {
        if (!$this->drawers->contains($drawer)) {
            $this->drawers->add($drawer);
            $drawer->cabinet = $this;
        }
    }

    public function removeDrawer(CabinetDrawer $drawer): void
    {
        if ($this->drawers->removeElement($drawer)) {
            $drawer->cabinet = null;
        }
    }
}

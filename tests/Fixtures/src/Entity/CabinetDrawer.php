<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use SortDirection;

/**
 * An item of {@see Cabinet::$drawers}: a label, an array column and an orphan-removing collection of
 * {@see CabinetDivider}s of its own.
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
     * @var Collection<int, CabinetDivider>
     */
    #[ORM\OneToMany(targetEntity: CabinetDivider::class, mappedBy: 'drawer', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => SortDirection::Ascending])]
    public Collection $dividers;

    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        #[ORM\Column(length: 32)]
        public string $label = '',
        #[ORM\Column(type: Types::JSON)]
        public array $details = [],
    ) {
        $this->dividers = new ArrayCollection();
    }

    public function addDivider(CabinetDivider $divider): void
    {
        if (!$this->dividers->contains($divider)) {
            $this->dividers->add($divider);
            $divider->drawer = $this;
        }
    }

    public function removeDivider(CabinetDivider $divider): void
    {
        if ($this->dividers->removeElement($divider)) {
            $divider->drawer = null;
        }
    }
}

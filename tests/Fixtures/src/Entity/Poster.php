<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use SortDirection;
use Sylament\Tests\Fixtures\Infolists\Doctrine\PosterStampType;
use Sylament\Tests\Fixtures\Infolists\Record\PosterStamp;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * A record that names stored files in every place one can be kept: a column of its own, a getter over it, a JSON list, an
 * embeddable, an owned collection of {@see PosterPrint}s and a {@see PosterArtist}. It refuses the title `refuse` as a
 * whole, after a form has written onto it.
 */
#[ORM\Entity]
class Poster
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\ManyToOne(cascade: ['persist'])]
    public ?PosterArtist $artist = null;

    /**
     * @var Collection<int, PosterPrint>
     */
    #[ORM\OneToMany(targetEntity: PosterPrint::class, mappedBy: 'poster', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => SortDirection::Ascending])]
    public Collection $prints;

    #[ORM\Embedded]
    public PosterLabel $label;

    #[ORM\Column(nullable: true, enumType: JarSeal::class)]
    public ?JarSeal $seal = null;

    #[ORM\Column(nullable: true)]
    public ?DateTimeImmutable $pinnedAt = null;

    #[ORM\Column(type: PosterStampType::NAME, length: 64, nullable: true)]
    public ?PosterStamp $stamp = null;

    #[ORM\Column(type: UuidType::NAME, nullable: true)]
    public ?Uuid $reference = null;

    /**
     * @param list<array{path: string}> $gallery
     */
    public function __construct(
        #[ORM\Column]
        public string $title = '',
        #[ORM\Column(nullable: true)]
        public ?string $cover = null,
        #[ORM\Column(type: Types::JSON)]
        public array $gallery = [],
    ) {
        $this->prints = new ArrayCollection();
        $this->label = new PosterLabel();
    }

    public function getCoverPath(): ?string
    {
        return $this->cover === null ? null : "posters/../{$this->cover}";
    }

    public function addPrint(PosterPrint $print): void
    {
        if (! $this->prints->contains($print)) {
            $this->prints->add($print);
            $print->poster = $this;
        }
    }

    public function removePrint(PosterPrint $print): void
    {
        $this->prints->removeElement($print);
    }

    #[Assert\Callback]
    public function refuseTitle(ExecutionContextInterface $context): void
    {
        if ($this->title === 'refuse') {
            $context->buildViolation('Refused.')->atPath('title')->addViolation();
        }
    }
}

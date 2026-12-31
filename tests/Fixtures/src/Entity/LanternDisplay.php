<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * An owner of a many-to-many of {@see CachedLantern}s whose members the second-level cache holds, though not the owner
 * itself.
 */
#[ORM\Entity]
class LanternDisplay
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    /**
     * @var Collection<int, CachedLantern>
     */
    #[ORM\ManyToMany(targetEntity: CachedLantern::class)]
    #[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
    public Collection $lanterns;

    public function __construct()
    {
        $this->lanterns = new ArrayCollection();
    }
}

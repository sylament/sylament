<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A record whose getter answers its file below an upload folder, so what it answers is not what its column holds, keeping
 * it in a property Doctrine does not map, and prefers a draft of its own or of the poster it reprints, which Doctrine maps
 * neither. It types one decimal column as a float and one as a string.
 */
#[ORM\Entity]
class FolderedPoster
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    public ?float $price = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    public ?string $weight = null;

    #[ORM\ManyToOne]
    public ?self $reprintOf = null;

    public ?string $draft = null;

    private ?string $path = null;

    public function __construct(
        #[ORM\Column]
        public string $title = '',
        #[ORM\Column(nullable: true)]
        private ?string $cover = null,
    ) {}

    public function getCover(): ?string
    {
        return $this->draft ?? $this->reprintOf->draft ?? $this->path ??= $this->cover === null ? null : "uploads/{$this->cover}";
    }

    public function setCover(?string $cover): void
    {
        $this->cover = $cover;
    }
}

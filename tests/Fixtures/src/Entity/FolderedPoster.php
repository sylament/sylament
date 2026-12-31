<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A record whose getter answers its file below an upload folder, so what it answers is not what its column holds, and
 * that types a decimal column as a float.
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

    public function __construct(
        #[ORM\Column]
        public string $title = '',
        #[ORM\Column(nullable: true)]
        private ?string $cover = null,
    ) {}

    public function getCover(): ?string
    {
        return $this->cover === null ? null : "uploads/{$this->cover}";
    }

    public function setCover(?string $cover): void
    {
        $this->cover = $cover;
    }
}

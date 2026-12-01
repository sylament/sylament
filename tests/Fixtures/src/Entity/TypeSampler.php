<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One column of every mapped type a generated resource form and table treat apart: a generated identifier, a
 * version, the strings its names single out, text, every number, a boolean, every immutable date and time, an enum,
 * a json, a simple array, a binary, a blob, an embeddable, the three timestamps and a nullable column.
 * It maps no mutable date or time, which DBAL deprecates whenever a schema is built over one, and it is only mapped,
 * never written, so its properties hold no default.
 */
#[ORM\Entity]
class TypeSampler
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Version]
    #[ORM\Column(type: Types::INTEGER)]
    public int $revision;

    #[ORM\Column(length: 80)]
    public string $title;

    #[ORM\Column(length: 120)]
    public string $email;

    #[ORM\Column(length: 120, nullable: true)]
    public ?string $contactEmail = null;

    #[ORM\Column(length: 120)]
    public string $password;

    #[ORM\Column(length: 40, nullable: true)]
    public ?string $tel = null;

    #[ORM\Column(nullable: true)]
    public ?string $website = null;

    #[ORM\Column(type: Types::TEXT)]
    public string $summary;

    #[ORM\Column(type: Types::INTEGER)]
    public int $quantity;

    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    public ?int $standing = null;

    #[ORM\Column(type: Types::BIGINT, nullable: true)]
    public ?string $views = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    public ?string $price = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    public ?float $ratio = null;

    #[ORM\Column]
    public bool $featured;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $bornOnImmutable = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $reviewedAtImmutable = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $zonedAtImmutable = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $opensAtImmutable = null;

    #[ORM\Column(enumType: ShelfZone::class)]
    public ShelfZone $zone;

    /**
     * @var array<mixed>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    public ?array $metadata = null;

    /**
     * @var array<string>|null
     */
    #[ORM\Column(type: Types::SIMPLE_ARRAY, nullable: true)]
    public ?array $keywords = null;

    #[ORM\Column(type: Types::BINARY, length: 16, nullable: true)]
    public ?string $digest = null;

    /**
     * @var resource|string|null
     */
    #[ORM\Column(type: Types::BLOB, nullable: true)]
    public mixed $payload = null;

    #[ORM\Embedded]
    public StowageLabel $label;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $updated_at = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $deletedAt = null;
}

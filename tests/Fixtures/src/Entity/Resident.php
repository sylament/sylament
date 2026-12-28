<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Sylament\Tests\Fixtures\Panels\Doctrine\Standing;
use Sylament\Tests\Fixtures\Panels\Doctrine\StandingType;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherAwareInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A class of users no firewall loads, with a value of each kind a stored row does not hand back as the same scalar: an
 * enum the mapping names, one the column's own type answers, a date, a decimal, a JSON document and two
 * embeddables, one readonly and one its property is. Its passwords are hashed as an {@see Account}'s, by a hasher it names itself,
 * and it takes an address in lower case alone, which its setter makes of any other and records, while a row may hold one
 * from before that rule.
 */
#[ORM\Entity]
class Resident implements PasswordAuthenticatedUserInterface, PasswordHasherAwareInterface, UserInterface
{
    /**
     * The changes it recorded, which no column stores, so a loaded resident has none to read, not even an empty list.
     *
     * @var list<string>
     */
    public array $events;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    public function __construct(
        #[Assert\Regex('/[A-Z]/', match: false)]
        #[ORM\Column(length: 180)]
        public string $email,
        #[ORM\Column]
        public string $passwordHash,
        #[ORM\Column(length: 16)]
        public ResidentRole $role,
        #[ORM\Column]
        public DateTimeImmutable $movedInAt,
        #[ORM\Embedded]
        public ResidentAddress $address,
        #[ORM\Column]
        public string $name = '',
        #[ORM\Column(type: StandingType::NAME, length: 16)]
        public Standing $standing = Standing::Good,
        #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
        public string $rent = '900.00',
        /** @var array<string, mixed> */
        #[ORM\Column]
        public array $preferences = [],
        #[ORM\Embedded]
        public readonly ResidentContact $contact = new ResidentContact(),
    ) {
        $this->events = [];
    }

    public function setEmail(string $email): void
    {
        $this->email = mb_strtolower($email);
        $this->events[] = "moved to {$this->email}";
    }

    public function getUserIdentifier(): string
    {
        return $this->email !== '' ? $this->email : 'unnamed';
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ['ROLE_' . mb_strtoupper($this->role->value)];
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function setPassword(string $hash): void
    {
        $this->passwordHash = $hash;
    }

    public function getPasswordHasherName(): string
    {
        return Account::class;
    }
}

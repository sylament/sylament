<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A class of users no firewall loads, with a value of each kind a stored row does not hand back as the same scalar: an
 * enum, a date and a readonly embeddable.
 */
#[ORM\Entity]
class Resident implements PasswordAuthenticatedUserInterface, UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    public function __construct(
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
    ) {}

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
}

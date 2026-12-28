<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A user the account pages register, sign in and write, keyed by a generated integer and signed in by a unique email;
 * its session copy carries the password's checksum, as MakerBundle's `make:user` writes it.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['email'])]
class Account implements MustVerifyEmail, PasswordAuthenticatedUserInterface, UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column]
    public bool $isVerified = false;

    public function __construct(
        #[ORM\Column(length: 180)]
        public string $email = '',
        #[ORM\Column]
        public string $password = '',
        #[ORM\Column]
        public string $name = '',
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
        return ['ROLE_USER'];
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getEmailForVerification(): string
    {
        return $this->email;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->isVerified;
    }

    public function markEmailAsVerified(): void
    {
        $this->isVerified = true;
    }

    public function markEmailAsUnverified(): void
    {
        $this->isVerified = false;
    }

    /**
     * @return array<mixed>
     */
    public function __serialize(): array
    {
        return [...(array) $this, 'password' => hash('crc32c', $this->password)];
    }
}

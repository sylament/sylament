<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A class of users keyed by the chapter they stand for and their email, both assigned, whose chapter starts blank, so a
 * registration that gives it none holds a key with a blank half.
 */
#[ORM\Entity]
class Delegate implements PasswordAuthenticatedUserInterface, UserInterface
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 32)]
        public string $chapter = '',
        #[ORM\Id]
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
}

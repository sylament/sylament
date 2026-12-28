<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The root of a single-table hierarchy of users, so a page that looks its users up by this class may find a
 * {@see HeadAttendant}, whose passwords an application may hash in a way of their own.
 */
#[ORM\Entity]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'kind', type: 'string', length: 16)]
#[ORM\DiscriminatorMap(['attendant' => Attendant::class, 'head' => HeadAttendant::class])]
class Attendant implements PasswordAuthenticatedUserInterface, UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    public function __construct(
        #[ORM\Column(length: 180)]
        public string $email = '',
        #[ORM\Column]
        public string $password = '',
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

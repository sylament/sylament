<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A second class of users beside {@see Account}, keyed by a string it is given, so its key can be one an account has, and
 * two of its keys can differ in case alone.
 */
#[ORM\Entity]
class Patron implements UserInterface
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 32)]
        public string $code,
    ) {}

    public function getUserIdentifier(): string
    {
        return $this->code !== '' ? $this->code : 'unnamed';
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }
}

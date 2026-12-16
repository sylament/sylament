<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infrastructure;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The user a test signs in with the tester's `actingAs()`; a test builds it by hand.
 */
#[Exclude]
final readonly class User implements UserInterface
{
    /**
     * @param non-empty-string $identifier
     * @param list<string> $roles
     */
    public function __construct(
        private string $identifier,
        private array $roles = ['ROLE_USER'],
    ) {}

    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return $this->roles;
    }
}

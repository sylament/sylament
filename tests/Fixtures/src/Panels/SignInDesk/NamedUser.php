<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Models\Contracts\HasAvatar;
use Sylament\Panels\Models\Contracts\HasName;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Security\Core\User\UserInterface;
use Twig\Markup;

/**
 * A user the way an application writes one that names itself and brings its own avatar, through Sylament's optional contracts.
 */
#[Exclude]
final readonly class NamedUser implements HasAvatar, HasName, UserInterface
{
    /**
     * @param non-empty-string $identifier
     * @param list<string> $roles
     */
    public function __construct(
        private string $identifier,
        private string|Markup $name,
        private ?string $avatarUrl = null,
        private array $roles = ['ROLE_USER'],
    ) {}

    public function getSylamentName(): string|Markup
    {
        return $this->name;
    }

    public function getSylamentAvatarUrl(): ?string
    {
        return $this->avatarUrl;
    }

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

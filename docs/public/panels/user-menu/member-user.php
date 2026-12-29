<?php

declare(strict_types=1);

namespace App\Entity;

use Sylament\Panels\Models\Contracts\HasAvatar;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class MemberUser implements HasAvatar, UserInterface
{
    /**
     * @param non-empty-string $email
     * @param list<string>     $roles
     */
    public function __construct(
        private string $email,
        private ?string $avatarPath = null,
        private array $roles = [],
    ) {}

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    public function getSylamentAvatarUrl(): ?string
    {
        return $this->avatarPath;
    }
}

return MemberUser::class;

<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use LogicException;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
class VerifiableUser implements MustVerifyEmail, UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column(unique: true)]
    private string $email = '';

    #[ORM\Column]
    private bool $isEmailVerified = false;

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getEmailForVerification(): string
    {
        return $this->email;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->isEmailVerified;
    }

    public function markEmailAsVerified(): void
    {
        $this->isEmailVerified = true;
    }

    public function markEmailAsUnverified(): void
    {
        $this->isEmailVerified = false;
    }

    public function getUserIdentifier(): string
    {
        return $this->email !== ''
            ? $this->email
            : throw new LogicException('The user has no email.');
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }
}

return VerifiableUser::class;

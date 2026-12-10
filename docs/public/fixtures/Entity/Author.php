<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Author
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column]
    private string $name = '';

    #[ORM\Column]
    private string $email = '';

    #[ORM\Column(nullable: true)]
    private ?string $editor = null;

    /**
     * @var list<string>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $reviewers = null;

    /**
     * @return list<string>
     */
    public function getReviewers(): array
    {
        return $this->reviewers ?? [];
    }

    /**
     * @param list<string> $reviewers
     */
    public function setReviewers(array $reviewers): void
    {
        $this->reviewers = $reviewers;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getEditor(): ?string
    {
        return $this->editor;
    }

    public function setEditor(?string $editor): void
    {
        $this->editor = $editor;
    }
}

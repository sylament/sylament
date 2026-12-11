<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\DeleteAction;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class PostRemoval implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public int $authorId = 0;

    #[LiveProp]
    public int $postId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        $this->resolveRecordUsing($this->findPost(...));
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record($this->findPost($this->postId));
    }

    private function findPost(mixed $key): ?Post
    {
        if (! is_scalar($key)) {
            return null;
        }

        return $this->entityManager
            ->getRepository(Post::class)
            ->findOneBy(['id' => $key, 'author' => $this->authorId]);
    }
}

return PostRemoval::class;

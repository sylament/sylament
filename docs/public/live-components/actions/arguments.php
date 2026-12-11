<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class PostCleanup implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public int $authorId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return array<Post>
     */
    public function getPosts(): array
    {
        return $this->entityManager
            ->getRepository(Post::class)
            ->findBy(['author' => $this->authorId]);
    }

    public function deleteAction(): Action
    {
        return Action::make('delete')
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                $this->entityManager->remove(
                    $this->findPost($arguments['post'] ?? null),
                );

                $this->entityManager->flush();
            });
    }

    private function findPost(mixed $id): Post
    {
        if (! is_scalar($id)) {
            throw new NotFoundHttpException();
        }

        return $this->entityManager
            ->getRepository(Post::class)
            ->findOneBy(['id' => $id, 'author' => $this->authorId])
            ?? throw new NotFoundHttpException();
    }
}

return PostCleanup::class;

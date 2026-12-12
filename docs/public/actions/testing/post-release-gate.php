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
class PostReleaseGate implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public int $postId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function publishAction(): Action
    {
        return Action::make('publish')
            ->requiresConfirmation()
            ->hidden(fn(): bool => $this->isPublished())
            ->extraModalFooterActions([
                Action::make('archive')
                    ->requiresConfirmation()
                    ->cancelParentActions()
                    ->action(function (): void {
                        $this->changeStatus('archived');
                    }),
            ])
            ->action(function (Action $action): void {
                if ($this->getPost()->getStatus() === 'in_review') {
                    $action->halt();
                }

                $this->changeStatus('published');
            });
    }

    private function isPublished(): bool
    {
        return $this->getPost()->getStatus() === 'published';
    }

    private function changeStatus(string $status): void
    {
        $this->getPost()->setStatus($status);

        $this->entityManager->flush();
    }

    private function getPost(): Post
    {
        return $this->entityManager->find(Post::class, $this->postId)
            ?? throw new NotFoundHttpException();
    }
}

return PostReleaseGate::class;

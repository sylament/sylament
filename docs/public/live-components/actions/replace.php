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
class PostWorkflow implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public int $postId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function submitAction(): Action
    {
        return Action::make('submit')
            ->requiresConfirmation()
            ->action(function (): void {
                $this->getPost()->setStatus('in_review');

                $this->entityManager->flush();

                $this->replaceMountedAction('publish');
            });
    }

    public function publishAction(): Action
    {
        return Action::make('publish')
            ->requiresConfirmation()
            ->action(function (): void {
                $this->getPost()->setStatus('published');

                $this->entityManager->flush();
            });
    }

    private function getPost(): Post
    {
        return $this->entityManager->find(Post::class, $this->postId)
            ?? throw new NotFoundHttpException();
    }
}

return PostWorkflow::class;

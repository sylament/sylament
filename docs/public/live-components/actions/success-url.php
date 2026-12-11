<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class PostApproval implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public int $postId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function approveAction(): Action
    {
        return Action::make('approve')
            ->requiresConfirmation()
            ->action(function (): void {
                $post = $this->entityManager->find(Post::class, $this->postId)
                    ?? throw new NotFoundHttpException();

                $post->setStatus('published');

                $this->entityManager->flush();
            });
    }

    public function getDefaultActionSuccessRedirectUrl(Action $action): ?string
    {
        return $action->getName() === 'approve'
            ? $this->urlGenerator->generate('post_queue')
            : null;
    }
}

return PostApproval::class;

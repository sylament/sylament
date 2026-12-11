<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class AuditedPostActions implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public int $postId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {}

    public function publishAction(): Action
    {
        return Action::make('publish')
            ->action(function (): void {
                $post = $this->entityManager->find(Post::class, $this->postId)
                    ?? throw new NotFoundHttpException();

                $post->setStatus('published');

                $this->entityManager->flush();
            });
    }

    protected function afterActionCalled(Action $action): void
    {
        $this->logger->info('Action called.', [
            'action' => $action->getName(),
        ]);
    }
}

return AuditedPostActions::class;

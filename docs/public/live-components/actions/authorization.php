<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Support\Authorization\DenyResponse;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
class PostModeration implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public int $postId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function approveAction(): Action
    {
        return Action::make('approve')
            ->authorizationTooltip();
    }

    public function getDefaultActionAuthorizationResponse(Action $action): ?AccessDecision
    {
        $post = $this->entityManager->find(Post::class, $this->postId);

        return $post?->getStatus() === 'draft'
            ? null
            : DenyResponse::make('published', 'The post is already published.');
    }

    public function getDefaultActionIndividualRecordAuthorizationResponseResolver(Action $action): ?Closure
    {
        return fn(Post $record): bool => $record->getStatus() === 'draft';
    }
}

return PostModeration::class;

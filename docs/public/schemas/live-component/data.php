<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Sylament\Schemas\Components\LiveComponent;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class PostComments
{
    use DefaultActionTrait;

    #[LiveProp]
    public ?int $postId = null;
}

return LiveComponent::make(PostComments::class)
    ->data(fn(?Post $record): array => ['postId' => $record?->id])
    ->key('post-comments');

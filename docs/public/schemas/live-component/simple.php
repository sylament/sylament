<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Sylament\Schemas\Components\LiveComponent;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class PostLikes
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $likes = 0;

    #[LiveAction]
    public function like(): void
    {
        $this->likes++;
    }
}

return LiveComponent::make(PostLikes::class)
    ->key('post-likes');

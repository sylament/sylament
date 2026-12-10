<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Sylament\Schemas\Components\LiveComponent;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class AuthorPosts
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $authorId = 0;

    #[LiveProp(writable: true)]
    public string $search = '';
}

return [
    LiveComponent::make(AuthorPosts::class, ['authorId' => 1])
        ->key('author-1'),
    LiveComponent::make(AuthorPosts::class, ['authorId' => 2])
        ->key('author-2'),
];

<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ReviewDesk extends Page
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function getHeaderActions(): array
    {
        return [
            Action::make('approveAll')
                ->action(function (): void {
                    $this->publishPostsInReview();

                    $this->emit('refresh-sidebar');
                }),
            Action::make('recount')
                ->dispatch('refresh-sidebar'),
        ];
    }

    private function publishPostsInReview(): void
    {
        $this->entityManager
            ->createQueryBuilder()
            ->update(Post::class, 'post')
            ->set('post.status', ':published')
            ->where('post.status = :review')
            ->setParameter('published', 'published')
            ->setParameter('review', 'in_review')
            ->getQuery()
            ->execute();
    }
}

return ReviewDesk::class;

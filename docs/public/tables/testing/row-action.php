<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostReviewTable;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Testing\TestAction;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostReviewTableDeleteTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testDeletesTheDraft(): void
    {
        $this->createLiveComponent(PostReviewTable::class)
            ->callAction(
                TestAction::make('delete')
                    ->table(6),
            );

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $this->assertNull($entityManager->find(Post::class, 6));
    }
}

return PostReviewTableDeleteTest::class;

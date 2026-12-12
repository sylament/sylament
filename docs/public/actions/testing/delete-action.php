<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostReview;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostReviewDeleteActionTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testDeletesThePost(): void
    {
        $this->createLiveComponent(PostReview::class, ['postId' => 6])
            ->callAction(DeleteAction::class);

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $this->assertNull($entityManager->find(Post::class, 6));
    }
}

return PostReviewDeleteActionTest::class;

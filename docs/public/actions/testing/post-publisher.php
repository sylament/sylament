<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostPublisher;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostPublisherPublishTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testPublishesThePost(): void
    {
        $this->createLiveComponent(PostPublisher::class, ['postId' => 6])
            ->callAction('publish');

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $post = $entityManager->find(Post::class, 6);
        $this->assertSame('published', $post?->getStatus());
    }
}

return PostPublisherPublishTest::class;

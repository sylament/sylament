<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostCleanup;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostCleanupArgumentsTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testDeletesThePostTheArgumentNames(): void
    {
        $this->createLiveComponent(PostCleanup::class, ['authorId' => 2])
            ->callAction('delete', arguments: [
                'post' => 6,
            ]);

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $this->assertNull($entityManager->find(Post::class, 6));
        $this->assertInstanceOf(Post::class, $entityManager->find(Post::class, 10));
    }
}

return PostCleanupArgumentsTest::class;

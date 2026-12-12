<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostBrowserTable;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableStatusActionTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testPublishesThePostOfTheCell(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->callTableColumnAction('status', 6);

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $post = $entityManager->find(Post::class, 6);
        $this->assertSame('published', $post?->getStatus());
    }
}

return PostBrowserTableStatusActionTest::class;

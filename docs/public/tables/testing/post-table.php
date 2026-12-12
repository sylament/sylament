<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostTable;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostTableListTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testListsThePosts(): void
    {
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $posts = $entityManager
            ->getRepository(Post::class)
            ->findBy(['id' => [1, 2, 3]]);

        $this->createLiveComponent(PostTable::class)
            ->assertCanSeeTableRecords($posts);
    }
}

return PostTableListTest::class;

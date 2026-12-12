<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Resources\Posts\Pages;

use App\Entity\Post;
use App\Sylament\Resources\Posts\Pages\CreatePost;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CreatePostCreateTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testCreatesThePostAndOpensItsEditPage(): void
    {
        $this->createLiveComponent(CreatePost::class)
            ->fillForm([
                'title' => 'Caching with Symfony',
                'status' => 'draft',
                'publishedAt' => '2026-04-06 09:00:00',
                'views' => 0,
                'featured' => false,
                'position' => 13,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Created')
            ->assertRedirect('/admin/posts/13/edit');

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $post = $entityManager->find(Post::class, 13);
        $this->assertSame('Caching with Symfony', $post?->getTitle());
    }
}

return CreatePostCreateTest::class;

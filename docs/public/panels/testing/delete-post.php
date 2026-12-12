<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Resources\Posts\Pages;

use App\Entity\Post;
use App\Sylament\Resources\Posts\Pages\EditPost;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EditPostDeleteTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testDeletesThePostAndOpensTheList(): void
    {
        $this->createLiveComponent(EditPost::class, [
            'record' => 6,
        ])
            ->callAction('delete')
            ->assertNotified('Deleted')
            ->assertRedirect('/admin/posts');

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $this->assertNull($entityManager->find(Post::class, 6));
    }
}

return EditPostDeleteTest::class;

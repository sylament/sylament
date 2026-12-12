<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Resources\Posts\Pages;

use App\Entity\Post;
use App\Sylament\Resources\Posts\Pages\EditPost;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EditPostSaveTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testPublishesTheDraft(): void
    {
        $this->createLiveComponent(EditPost::class, [
            'record' => 6,
        ])
            ->assertFormSet([
                'status' => 'draft',
            ])
            ->fillForm([
                'status' => 'published',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNoRedirect()
            ->assertNotified('Saved');

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $post = $entityManager->find(Post::class, 6);
        $this->assertSame('published', $post?->getStatus());
    }
}

return EditPostSaveTest::class;

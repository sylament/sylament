<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Resources\PostSections;

use App\Entity\PostSection;
use App\Sylament\Resources\PostSections\CreatePostSection;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CreatePostSectionCreateTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testAddsASectionToThePost(): void
    {
        $this->createLiveComponent(CreatePostSection::class, [
            'parentRecords' => [
                'post' => 1,
            ],
        ])
            ->fillForm([
                'heading' => 'Deploying the application',
                'body' => 'Build the assets, then warm the cache.',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/posts/1/post-sections/4/edit');

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $section = $entityManager->find(PostSection::class, 4);
        $this->assertSame(
            'Getting started with Symfony',
            $section?->getPost()?->getTitle(),
        );
    }
}

return CreatePostSectionCreateTest::class;

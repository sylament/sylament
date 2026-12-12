<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Resources\Posts\RelationManagers;

use App\Entity\Post;
use App\Entity\Tag;
use App\Sylament\Resources\Posts\Pages\EditPost;
use App\Sylament\Resources\Posts\RelationManagers\TagsRelationManager;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Testing\TestAction;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TagsRelationManagerCreateTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testListsTheTagsOfThePostAndCreatesOne(): void
    {
        $this->createLiveComponent(TagsRelationManager::class, [
            'ownerRecord' => 1,
            'pageClass' => EditPost::class,
        ])
            ->assertCanSeeTableRecords([1, 2])
            ->assertCanNotSeeTableRecords([3])
            ->callAction(
                TestAction::make('create')
                    ->table(),
                data: [
                    'name' => 'caching',
                ],
            )
            ->assertHasNoFormErrors();

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $post = $entityManager->find(Post::class, 1);
        $this->assertInstanceOf(Post::class, $post);

        $names = $post->getTags()
            ->map(fn(Tag $tag): string => $tag->getName())
            ->toArray();
        $this->assertContains('caching', $names);
    }
}

return TagsRelationManagerCreateTest::class;

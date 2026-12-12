<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostBrowserTable;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Testing\TestAction;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableBulkDeleteTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testDeletesTheSelectedDrafts(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->selectTableRecords([6, 10])
            ->callAction(
                TestAction::make('delete')
                    ->table()
                    ->bulk(),
            );

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $posts = $entityManager->getRepository(Post::class);

        $this->assertSame(10, $posts->count([]));
        $this->assertSame(1, $posts->count(['status' => 'draft']));
    }
}

return PostBrowserTableBulkDeleteTest::class;

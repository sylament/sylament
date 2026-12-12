<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostReleaseGate;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostReleaseGateArchiveTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testArchivesThePostFromThePublishModal(): void
    {
        $this->createLiveComponent(PostReleaseGate::class, ['postId' => 6])
            ->callAction('publish.archive');

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $post = $entityManager->find(Post::class, 6);
        $this->assertSame('archived', $post?->getStatus());
    }
}

return PostReleaseGateArchiveTest::class;

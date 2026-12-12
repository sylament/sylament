<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Entity\Post;
use App\Twig\Components\PostReleaseGate;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostReleaseGateHaltTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testKeepsAPostInReviewUnpublished(): void
    {
        $this->createLiveComponent(PostReleaseGate::class, ['postId' => 4])
            ->callAction('publish')
            ->assertActionHalted('publish')
            ->unmountAction()
            ->assertActionNotMounted();

        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $post = $entityManager->find(Post::class, 4);
        $this->assertSame('in_review', $post?->getStatus());
    }
}

return PostReleaseGateHaltTest::class;

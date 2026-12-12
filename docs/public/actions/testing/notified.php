<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostDesk;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostDeskNotificationTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testNotifiesThatThePostIsPublished(): void
    {
        $this->createLiveComponent(PostDesk::class, ['postId' => 6])
            ->callAction('publish')
            ->assertNotified('Post published');
    }
}

return PostDeskNotificationTest::class;

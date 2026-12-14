<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostAnnouncer;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostAnnouncerAnnouncedTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSendsTheEvents(): void
    {
        $announcer = $this->createLiveComponent(PostAnnouncer::class)
            ->call('announce');

        $this->assertComponentEmitEvent($announcer, 'postPublished')
            ->withData([
                'channel' => 'newsletter',
            ]);
        $this->assertComponentNotEmitEvent($announcer, 'postArchived');
        $this->assertComponentDispatchBrowserEvent($announcer, 'post-announced')
            ->withPayload([
                'channel' => 'newsletter',
            ]);
        $this->assertComponentNotDispatchBrowserEvent($announcer, 'post-archived');
    }
}

return PostAnnouncerAnnouncedTest::class;

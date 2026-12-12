<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PublishedPostLog;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PublishedPostLogEmitTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testRemembersTheChannel(): void
    {
        $log = $this->createLiveComponent(PublishedPostLog::class)
            ->emit('postPublished', [
                'channel' => 'newsletter',
            ])
            ->component();

        $this->assertInstanceOf(PublishedPostLog::class, $log);
        $this->assertSame('newsletter', $log->lastChannel);
    }
}

return PublishedPostLogEmitTest::class;

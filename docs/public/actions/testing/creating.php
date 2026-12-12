<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostPublisherRenderTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testShowsThePostTitle(): void
    {
        $html = $this->createLiveComponent('PostPublisher', ['postId' => 6])
            ->render()
            ->toString();

        $this->assertStringContainsString(
            'Writing reusable Twig components',
            $html,
        );
    }
}

return PostPublisherRenderTest::class;

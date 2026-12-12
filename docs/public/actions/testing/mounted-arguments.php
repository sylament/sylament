<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostCleanup;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Actions\Testing\TestAction;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostCleanupMountedArgumentsTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testMountsTheDeleteForThePost(): void
    {
        $this->createLiveComponent(PostCleanup::class, ['authorId' => 2])
            ->mountAction('delete', arguments: [
                'post' => 6,
            ])
            ->assertActionMounted(
                TestAction::make('delete')
                    ->arguments(
                        fn(array $arguments): bool => $arguments['post'] === 6,
                    ),
            );
    }
}

return PostCleanupMountedArgumentsTest::class;

<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostReleaseGate;
use Sylament\Actions\Action;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostReleaseGateVisibleTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testOffersPublishForADraft(): void
    {
        $this->createLiveComponent(PostReleaseGate::class, ['postId' => 6])
            ->assertActionVisible('publish')
            ->assertActionExists(
                'publish',
                checkActionUsing: fn(Action $action): bool => $action->isConfirmationRequired(),
            );
    }
}

return PostReleaseGateVisibleTest::class;

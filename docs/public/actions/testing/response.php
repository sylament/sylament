<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\FeedbackForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FeedbackFormResponseTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testShowsTheErrorOfAnEmptyFeedback(): void
    {
        $tester = $this->createLiveComponent(FeedbackForm::class)
            ->call('submit');

        $this->assertSame(422, $tester->response()->getStatusCode());
        $this->assertStringContainsString(
            'This value should not be blank.',
            $tester->render()->toString(),
        );
    }
}

return FeedbackFormResponseTest::class;

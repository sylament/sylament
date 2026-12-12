<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostFeedback;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostFeedbackReportTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testHoldsTheMessageOfTheMountedAction(): void
    {
        $this->createLiveComponent(PostFeedback::class)
            ->mountAction('report')
            ->fillForm([
                'message' => 'The second paragraph repeats the first.',
            ])
            ->assertSchemaStateSet([
                'message' => 'The second paragraph repeats the first.',
            ]);
    }
}

return PostFeedbackReportTest::class;

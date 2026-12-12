<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\FeedbackForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FeedbackFormResetTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testEmptiesTheFormAfterSubmitting(): void
    {
        $this->createLiveComponent(FeedbackForm::class)
            ->fillForm([
                'feedback' => 'The examples are easy to follow.',
            ])
            ->assertSchemaStateSet([
                'feedback' => 'The examples are easy to follow.',
            ])
            ->call('submit')
            ->assertSchemaStateSet([
                'feedback' => null,
            ]);
    }
}

return FeedbackFormResetTest::class;

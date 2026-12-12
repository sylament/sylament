<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Contact\ContactInbox;
use App\Twig\Components\FeedbackForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FeedbackFormLiveActionTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSubmitsTheFeedback(): void
    {
        $this->createLiveComponent(FeedbackForm::class)
            ->set('data.feedback', 'Is the talk recorded?')
            ->call('submit');

        $inbox = self::getContainer()->get(ContactInbox::class);
        $this->assertInstanceOf(ContactInbox::class, $inbox);

        $this->assertSame([
            [
                'feedback' => 'Is the talk recorded?',
            ],
        ], $inbox->messages());
    }
}

return FeedbackFormLiveActionTest::class;

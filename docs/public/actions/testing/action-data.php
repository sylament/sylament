<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Contact\ContactInbox;
use App\Twig\Components\PostFeedback;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostFeedbackActionDataTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testReportsTheMessage(): void
    {
        $this->createLiveComponent(PostFeedback::class)
            ->callAction('report', data: [
                'message' => 'Broken link',
            ]);

        $inbox = self::getContainer()->get(ContactInbox::class);
        $this->assertInstanceOf(ContactInbox::class, $inbox);

        $this->assertSame([
            [
                'message' => 'Broken link',
            ],
        ], $inbox->messages());
    }
}

return PostFeedbackActionDataTest::class;

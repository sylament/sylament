<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Contact\ContactInbox;
use App\Twig\Components\PostFeedback;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostFeedbackMountTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testReportsAfterTheFormIsFilled(): void
    {
        $this->createLiveComponent(PostFeedback::class)
            ->mountAction('report')
            ->assertActionMounted('report')
            ->fillForm([
                'message' => 'Broken link',
            ])
            ->callMountedAction()
            ->assertActionNotMounted();

        $inbox = self::getContainer()->get(ContactInbox::class);
        $this->assertInstanceOf(ContactInbox::class, $inbox);

        $this->assertCount(1, $inbox->messages());
    }
}

return PostFeedbackMountTest::class;

<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Contact\ContactInbox;
use App\Twig\Components\QuoteRequest;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class QuoteRequestSubmitTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSendsBothForms(): void
    {
        $this->createLiveComponent(QuoteRequest::class)
            ->fillForm([
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
            ])
            ->fillForm([
                'brief' => 'A booking page for our workshops.',
            ], form: 'project')
            ->call('submit');

        $inbox = self::getContainer()->get(ContactInbox::class);
        $this->assertInstanceOf(ContactInbox::class, $inbox);

        $this->assertSame([
            [
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
                'brief' => 'A booking page for our workshops.',
            ],
        ], $inbox->messages());
    }
}

return QuoteRequestSubmitTest::class;

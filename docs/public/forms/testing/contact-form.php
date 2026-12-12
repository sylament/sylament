<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Contact\ContactInbox;
use App\Twig\Components\ContactForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ContactFormSubmitTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSendsTheMessage(): void
    {
        $this->createLiveComponent(ContactForm::class)
            ->fillForm([
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
                'message' => 'Is the talk recorded?',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        $inbox = self::getContainer()->get(ContactInbox::class);
        $this->assertInstanceOf(ContactInbox::class, $inbox);

        $this->assertCount(1, $inbox->messages());
    }
}

return ContactFormSubmitTest::class;

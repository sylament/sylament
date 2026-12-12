<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\ContactForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Forms\Validation\RequiredValue;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ContactFormValidationTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testRequiresAnEmail(): void
    {
        $this->createLiveComponent(ContactForm::class)
            ->fillForm([
                'name' => 'Ada Lovelace',
                'message' => 'Is the talk recorded?',
            ])
            ->call('submit')
            ->assertHasFormErrors([
                'email' => RequiredValue::class,
            ])
            ->assertHasNoFormErrors([
                'name',
                'message',
            ]);
    }
}

return ContactFormValidationTest::class;

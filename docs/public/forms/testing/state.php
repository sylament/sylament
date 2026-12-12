<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\NewsletterSignup;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class NewsletterSignupStateTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testFillsTheEmailItWasGiven(): void
    {
        $this->createLiveComponent(NewsletterSignup::class, [
            'email' => 'ada@example.com',
        ])
            ->assertFormSet([
                'name' => null,
                'email' => 'ada@example.com',
            ]);
    }
}

return NewsletterSignupStateTest::class;

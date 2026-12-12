<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\QuoteRequest;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class QuoteRequestStateTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testHoldsTheFilledName(): void
    {
        $this->createLiveComponent(QuoteRequest::class)
            ->fillForm([
                'name' => 'Ada Lovelace',
            ])
            ->assertSchemaStateSet([
                'name' => 'Ada Lovelace',
                'email' => null,
            ]);
    }
}

return QuoteRequestStateTest::class;

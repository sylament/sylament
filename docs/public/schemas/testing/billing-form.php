<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\BillingForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class BillingFormShippingTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testHoldsTheShippingCity(): void
    {
        $this->createLiveComponent(BillingForm::class)
            ->fillForm([
                'city' => 'Lyon',
            ], form: 'shipping')
            ->assertSchemaStateSet([
                'street' => null,
                'city' => 'Lyon',
            ], schema: 'shipping');
    }
}

return BillingFormShippingTest::class;

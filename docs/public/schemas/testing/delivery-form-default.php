<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\DeliveryForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeliveryFormDefaultSchemaTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testTestsTheShippingSchemaByDefault(): void
    {
        $this->createLiveComponent(DeliveryForm::class)
            ->assertSchemaStateSet([
                'city' => 'Lyon',
            ]);
    }
}

return DeliveryFormDefaultSchemaTest::class;

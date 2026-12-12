<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostSlugForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Actions\Testing\TestAction;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostSlugFormHintActionTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testGeneratesTheSlugFromTheTitle(): void
    {
        $this->createLiveComponent(PostSlugForm::class)
            ->fillForm([
                'title' => 'Writing reusable Twig components',
            ])
            ->callAction(
                TestAction::make('generate')
                    ->schemaComponent('slug'),
            )
            ->assertFormSet([
                'slug' => 'writing-reusable-twig-components',
            ]);
    }
}

return PostSlugFormHintActionTest::class;

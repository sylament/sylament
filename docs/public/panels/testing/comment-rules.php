<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Pages;

use App\Sylament\Pages\CommentRules;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CommentRulesModeratedTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testShowsTheTextOfAModeratedPlugin(): void
    {
        $page = $this->createLiveComponent(CommentRules::class, [
            'panelId' => 'community',
        ]);

        $this->assertStringContainsString(
            'A moderator approves each comment before it shows.',
            $page->render()->toString(),
        );
    }
}

return CommentRulesModeratedTest::class;

<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostBrowserTable;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableFilterTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testNarrowsThePosts(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->filterTable('status', 'draft')
            ->assertCountTableRecords(3)
            ->assertCanSeeTableRecords([6, 10, 12])
            ->filterTable('featured')
            ->assertCountTableRecords(0);
    }
}

return PostBrowserTableFilterTest::class;

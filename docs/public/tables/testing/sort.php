<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostBrowserTable;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableSortTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testListsTheMostViewedFirst(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->sortTable('views', 'desc')
            ->assertCanSeeTableRecords([5, 9, 7], inOrder: true);
    }
}

return PostBrowserTableSortTest::class;

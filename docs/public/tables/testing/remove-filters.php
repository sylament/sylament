<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostBrowserTable;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableFilterResetTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testRemovesOneFilterAndThenAll(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->filterTable('status', 'draft')
            ->filterTable('featured', false)
            ->assertCountTableRecords(3)
            ->removeTableFilter('status')
            ->assertCountTableRecords(8)
            ->removeTableFilters()
            ->assertCountTableRecords(12)
            ->filterTable('status', 'draft')
            ->assertCountTableRecords(3)
            ->resetTableFilters()
            ->assertCountTableRecords(12);
    }
}

return PostBrowserTableFilterResetTest::class;

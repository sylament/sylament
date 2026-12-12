<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostBrowserTable;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableSearchTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSearchesTheTitles(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->searchTable('Twig')
            ->assertCanSeeTableRecords([2, 6])
            ->assertCountTableRecords(2);
    }

    public function testSearchesTheStatusColumn(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->searchTableColumns([
                'status' => 'draft',
            ])
            ->assertCanSeeTableRecords([6, 10, 12])
            ->assertCountTableRecords(3);
    }
}

return PostBrowserTableSearchTest::class;

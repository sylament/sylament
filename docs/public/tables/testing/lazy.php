<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\LazyPostTable;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class LazyPostTableLoadTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testShowsThePostsOnceLoaded(): void
    {
        $this->createLiveComponent(LazyPostTable::class)
            ->loadTable()
            ->assertCanSeeTableRecords([1, 2, 3]);
    }
}

return LazyPostTableLoadTest::class;

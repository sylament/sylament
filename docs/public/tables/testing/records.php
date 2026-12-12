<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostTable;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostTableRecordsTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testShowsTenOfTwelvePosts(): void
    {
        $this->createLiveComponent(PostTable::class)
            ->assertCanSeeTableRecords([3, 1, 2])
            ->assertCanSeeTableRecords([1, 2, 10], inOrder: true)
            ->assertCanNotSeeTableRecords([11, 12])
            ->assertCountTableRecords(12);
    }
}

return PostTableRecordsTest::class;

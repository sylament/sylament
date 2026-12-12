<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\Pages\ListPosts;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListPostsRecordsTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testListsTheFirstPageOfThePosts(): void
    {
        $this->createLiveComponent(ListPosts::class)
            ->assertCanSeeTableRecords([1, 2, 3])
            ->assertCountTableRecords(12);
    }
}

return ListPostsRecordsTest::class;

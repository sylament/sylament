<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Resources\Posts;

use App\Sylament\Resources\Posts\ListTabbedPosts;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListTabbedPostsTabTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testListsThePostsInReview(): void
    {
        $this->createLiveComponent(ListTabbedPosts::class, [
            'activeTab' => 'in_review',
        ])
            ->assertCanSeeTableRecords([4, 8, 11])
            ->assertCanNotSeeTableRecords([1, 6])
            ->assertCountTableRecords(3);
    }
}

return ListTabbedPostsTabTest::class;

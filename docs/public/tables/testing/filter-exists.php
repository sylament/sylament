<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostBrowserTable;
use Sylament\Tables\Filters\BaseFilter;
use Sylament\Tables\Filters\TernaryFilter;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableFiltersTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testHasATernaryFeaturedFilter(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->assertTableFilterExists(
                'featured',
                fn(BaseFilter $filter): bool => $filter instanceof TernaryFilter,
            );
    }
}

return PostBrowserTableFiltersTest::class;

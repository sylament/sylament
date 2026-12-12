<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\PostBrowserTable;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PostBrowserTableColumnsTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testShowsTheViewsOfAPost(): void
    {
        $this->createLiveComponent(PostBrowserTable::class)
            ->assertTableColumnExists('title')
            ->assertTableColumnExists(
                'views',
                fn(Column $column): bool => $column->getState() === 2180,
                record: 5,
            );
    }
}

return PostBrowserTableColumnsTest::class;

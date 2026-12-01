<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Archive;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Article;

/**
 * A resource in a sub-namespace of the discovered one.
 */
final class ShelfResource extends Resource
{
    protected static ?string $recordClass = Article::class;
}

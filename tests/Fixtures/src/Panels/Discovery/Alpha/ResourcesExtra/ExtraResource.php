<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\ResourcesExtra;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Article;

/**
 * A resource in a sibling namespace whose name starts with the discovered one's last segment.
 */
final class ExtraResource extends Resource
{
    protected static ?string $recordClass = Article::class;
}

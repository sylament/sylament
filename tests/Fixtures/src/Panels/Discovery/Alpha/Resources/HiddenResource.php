<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Article;

/**
 * A resource inside the discovered namespace that opts out of discovery.
 */
final class HiddenResource extends Resource
{
    protected static ?string $recordClass = Article::class;

    protected static bool $isDiscovered = false;
}

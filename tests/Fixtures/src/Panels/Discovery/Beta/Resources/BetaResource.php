<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Beta\Resources;

use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Fixtures\Entity\Article;

/**
 * A resource of the second panel's namespace.
 */
final class BetaResource extends Resource
{
    protected static ?string $recordClass = Article::class;
}

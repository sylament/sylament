<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * The `decorated_components` environment's replacement of the {@see PottingShedResource}, by its own attribute, keeping its slug.
 */
#[When(env: 'decorated_components')]
#[AsDecorator(decorates: PottingShedResource::class)]
final class DecoratedPottingShedResource extends PottingShedResource
{
    protected static ?string $slug = 'potting-sheds';
}

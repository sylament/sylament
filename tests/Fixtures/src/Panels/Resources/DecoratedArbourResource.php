<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * The `decorated_components` environment's replacement of the {@see ArbourResource}, by its own attribute, moving it to a slug it declares.
 */
#[When(env: 'decorated_components')]
#[AsDecorator(decorates: ArbourResource::class)]
final class DecoratedArbourResource extends ArbourResource
{
    protected static ?string $slug = 'bowers';
}

<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * The `decorated_components` environment's replacement of the {@see GreetingPlugin}, by its own attribute.
 */
#[When(env: 'decorated_components')]
#[AsDecorator(decorates: GreetingPlugin::class)]
final class DecoratedGreetingPlugin extends GreetingPlugin
{
}

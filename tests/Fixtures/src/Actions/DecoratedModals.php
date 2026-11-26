<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\Twig\Components\Modals;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * A decorator of `Modals` that claims its name again, as an application's copy of the shipped attribute does; only the `decorated_components` environment registers it, since everywhere else it would claim the name beside `Modals`.
 */
#[When(env: 'decorated_components')]
#[AsDecorator(decorates: Modals::class)]
#[AsTwigComponent(name: 'SylamentActions:Modals', template: '@SylamentActions/components/Modals/index.html.twig')]
final class DecoratedModals extends Modals
{
}

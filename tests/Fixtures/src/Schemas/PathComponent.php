<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\Component;

/**
 * A component of an application's own that carries a state path and is no field: it draws the value the host holds there.
 */
class PathComponent extends Component
{
    protected string $template = '@Fixtures/schemas/PathComponent.html.twig';

    public static function make(string $statePath): static
    {
        $component = static::newInstance();

        $component->statePath($statePath);

        $component->configure();

        return $component;
    }
}

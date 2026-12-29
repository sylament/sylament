<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Concerns\HasName;

/**
 * A component that shows a value under a name and a state path, and holds none of its host's state.
 */
class DisplayOnlyComponent extends Component
{
    use HasName;

    public const string SHOWN = 'Shown';

    protected string $template = '@Fixtures/schemas/DisplayOnlyComponent.html.twig';

    public static function make(string $name): static
    {
        $component = static::newInstance();

        $component->name($name)->statePath($name);

        $component->configure();

        return $component;
    }

    public function isStateBound(): bool
    {
        return false;
    }

    public function getState(): mixed
    {
        return self::SHOWN;
    }
}

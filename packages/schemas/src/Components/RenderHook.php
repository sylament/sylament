<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

use Closure;
use Sylament\Schemas\Contracts\HasRenderHookScopes;

use function Sylament\Support\wrap;

class RenderHook extends Component
{
    protected string $template = '@SylamentSchemas/partials/RenderHook/index.html.twig';

    protected string|Closure $name;

    /**
     * @var string|array<string>|Closure|null
     */
    protected string|array|Closure|null $scopes = null;

    /**
     * @param string|array<string>|null $scopes
     */
    public static function make(string $name, string|array|null $scopes = null): static
    {
        $static = static::newInstance();

        $static->name($name);
        $static->scopes($scopes);

        $static->configure();

        return $static;
    }

    public function name(string|Closure $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getName(): string
    {
        return $this->evaluate($this->name);
    }

    /**
     * @param string|array<string>|Closure|null $scopes
     */
    public function scopes(string|array|Closure|null $scopes): static
    {
        $this->scopes = $scopes;

        return $this;
    }

    /**
     * @return array<string>
     */
    public function getScopes(): array
    {
        $scopes = wrap($this->evaluate($this->scopes));

        $liveComponent = $this->getLiveComponentOrNull();

        if ($liveComponent instanceof HasRenderHookScopes) {
            $scopes = [
                ...$scopes,
                ...$liveComponent->getRenderHookScopes(),
            ];
        }

        return array_unique($scopes);
    }
}

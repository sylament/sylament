<?php

declare(strict_types=1);

namespace App\Sylament\Schemas\Components;

use Closure;
use Sylament\Schemas\Components\Component;

class Callout extends Component
{
    protected string $template = 'sylament/schemas/components/callout.html.twig';

    protected string|Closure|null $heading = null;

    public static function make(string|Closure|null $heading = null): static
    {
        $static = static::newInstance();

        $static->heading($heading);

        $static->configure();

        return $static;
    }

    public function heading(string|Closure|null $heading): static
    {
        $this->heading = $heading;

        return $this;
    }

    public function getHeading(): ?string
    {
        return $this->evaluate($this->heading);
    }
}

return Callout::class;

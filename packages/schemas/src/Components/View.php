<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

class View extends Component
{
    public static function make(string $template): static
    {
        $static = static::newInstance();
        $static->template($template);
        $static->configure();

        return $static;
    }
}

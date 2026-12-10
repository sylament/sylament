<?php

declare(strict_types=1);

namespace App\Sylament\Schemas\Components;

use Sylament\Schemas\Components\Component;

class Card extends Component
{
    protected string $template = 'sylament/schemas/components/card.html.twig';

    public static function make(): static
    {
        $static = static::newInstance();

        $static->configure();

        return $static;
    }
}

return Card::class;

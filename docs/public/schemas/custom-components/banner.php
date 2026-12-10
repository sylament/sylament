<?php

declare(strict_types=1);

namespace App\Sylament\Schemas\Components;

use Sylament\Schemas\Components\Component;

class Banner extends Component
{
    protected string $template = 'sylament/schemas/components/banner.html.twig';

    public static function make(): static
    {
        $static = static::newInstance();

        $static->configure();

        return $static;
    }

    /**
     * @param array<Component> $components
     */
    public function footer(array $components): static
    {
        $this->childComponents($components, 'footer');

        return $this;
    }
}

return Banner::class;

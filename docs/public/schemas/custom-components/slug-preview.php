<?php

declare(strict_types=1);

namespace App\Sylament\Schemas\Components;

use Sylament\Schemas\Components\Component;
use Sylament\Support\Components\Attributes\Exposed;
use Symfony\Component\String\Slugger\AsciiSlugger;

class SlugPreview extends Component
{
    protected string $template = 'sylament/schemas/components/slug-preview.html.twig';

    public static function make(): static
    {
        $static = static::newInstance();

        $static->configure();

        return $static;
    }

    #[Exposed]
    public function slugify(string $title): string
    {
        return new AsciiSlugger()->slug($title)->lower()->toString();
    }
}

return SlugPreview::class;

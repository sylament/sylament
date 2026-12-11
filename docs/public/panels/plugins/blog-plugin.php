<?php

declare(strict_types=1);

namespace App\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;

final class BlogPlugin extends Plugin
{
    public function getId(): string
    {
        return 'blog';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->discoverResources(
                in: __DIR__ . '/Blog/Resources',
                for: 'App\Plugins\Blog\Resources',
            );
    }
}

return BlogPlugin::class;

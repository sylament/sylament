<?php

declare(strict_types=1);

namespace App\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;

final class NewsletterPlugin extends Plugin
{
    private bool $archive = false;

    public function withArchive(): static
    {
        $this->archive = true;

        return $this;
    }

    public function getId(): string
    {
        return 'newsletter';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->discoverResources(
                in: __DIR__ . '/Newsletter/Resources',
                for: 'App\Plugins\Newsletter\Resources',
            );

        if ($this->archive) {
            $panel
                ->discoverPages(
                    in: __DIR__ . '/Newsletter/Archive',
                    for: 'App\Plugins\Newsletter\Archive',
                );
        }
    }
}

return NewsletterPlugin::class;

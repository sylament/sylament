<?php

declare(strict_types=1);

namespace App\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;

final class CommentsPlugin extends Plugin
{
    private bool $isModerated = false;

    public function getId(): string
    {
        return 'comments';
    }

    public function moderated(bool $condition = true): static
    {
        $this->isModerated = $condition;

        return $this;
    }

    public function isModerated(): bool
    {
        return $this->isModerated;
    }

    public function register(Panel $panel): void
    {
        $panel
            ->discoverResources(
                in: __DIR__ . '/Comments/Resources',
                for: 'App\Plugins\Comments\Resources',
            );
    }
}

return CommentsPlugin::class;

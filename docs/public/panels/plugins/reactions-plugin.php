<?php

declare(strict_types=1);

namespace App\Plugins;

use LogicException;
use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;

final class ReactionsPlugin extends Plugin
{
    public function getId(): string
    {
        return 'reactions';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void
    {
        if (! $panel->hasPlugin('comments')) {
            throw new LogicException(
                'ReactionsPlugin needs CommentsPlugin on this panel.',
            );
        }
    }
}

return ReactionsPlugin::class;

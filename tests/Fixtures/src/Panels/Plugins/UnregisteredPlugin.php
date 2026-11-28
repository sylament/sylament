<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * A plugin no service registers.
 */
#[Exclude]
final class UnregisteredPlugin extends Plugin
{
    public function getId(): string
    {
        return 'unregistered';
    }

    public function register(Panel $panel): void
    {
    }
}

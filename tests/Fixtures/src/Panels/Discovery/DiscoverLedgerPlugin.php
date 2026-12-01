<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\LedgerResource;

/**
 * A plugin whose `register()` lists a resource the panel also discovers.
 */
final class DiscoverLedgerPlugin extends Plugin
{
    public function getId(): string
    {
        return 'discover-ledger';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([LedgerResource::class]);
    }
}

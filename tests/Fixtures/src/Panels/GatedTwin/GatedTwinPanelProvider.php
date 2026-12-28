<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedTwin;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\GatedDesk\TallyPage;

/**
 * A panel that answers the gated desk's home and tally page in its place on a domain of its own,
 * `gated-twin.example.test`, where every other page of the gated desk is still served and {@see GatedTwinVoter} opens
 * the paths under the desk's `ROLE_ADMIN` rule to everyone. Its jotter page is its own alone.
 */
final class GatedTwinPanelProvider extends PanelProvider
{
    public const string DOMAIN = 'gated-twin.example.test';

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('gated-twin')
            ->path('gated-desk')
            ->domain(self::DOMAIN)
            ->pages([TallyPage::class, JotterPage::class]);
    }
}

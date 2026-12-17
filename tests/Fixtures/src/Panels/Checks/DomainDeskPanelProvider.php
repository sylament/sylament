<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\SignInDesk\DeskHomePage;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * A login panel served on a domain of its own, `desk.example.test`, which the kernel does not register: a check's case hands
 * it over with the routes it loads, so no other test meets its routes.
 */
#[Exclude]
final class DomainDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('domain-desk')
            ->path('domain-desk')
            ->domain('desk.example.test')
            ->login()
            ->pages([DeskHomePage::class]);
    }
}

<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

abstract class TenantSettingsPage extends Page
{
    public function getSubNavigation(): array
    {
        return [
            ...$this->generateNavigationItems([
                TenantDomains::class,
                TenantSecurity::class,
            ]),
            NavigationItem::make('Help center')
                ->url('https://example.com/help')
                ->openUrlInNewTab(),
        ];
    }
}

#[AsLiveComponent]
final class TenantDomains extends TenantSettingsPage
{
    protected static ?string $title = 'Domains';
}

#[AsLiveComponent]
final class TenantSecurity extends TenantSettingsPage
{
    protected static ?string $title = 'Security';
}

return TenantDomains::class;

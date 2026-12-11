<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

abstract class WorkspaceSettingsPage extends Page
{
    public function getSubNavigation(): array
    {
        return $this->generateNavigationItems([
            WorkspaceGeneral::class,
            WorkspaceMembers::class,
            WorkspaceBilling::class,
        ]);
    }
}

#[AsLiveComponent]
final class WorkspaceGeneral extends WorkspaceSettingsPage
{
    protected static ?string $title = 'General';
}

#[AsLiveComponent]
final class WorkspaceMembers extends WorkspaceSettingsPage
{
    protected static ?string $title = 'Members';
}

#[AsLiveComponent]
final class WorkspaceBilling extends WorkspaceSettingsPage
{
    protected static ?string $title = 'Billing';
}

return WorkspaceGeneral::class;

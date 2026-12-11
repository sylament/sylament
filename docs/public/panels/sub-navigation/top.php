<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Enums\SubNavigationPosition;
use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

abstract class ProjectSettingsPage extends Page
{
    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public function getSubNavigation(): array
    {
        return $this->generateNavigationItems([
            ProjectGeneral::class,
            ProjectMembers::class,
        ]);
    }
}

#[AsLiveComponent]
final class ProjectGeneral extends ProjectSettingsPage
{
    protected static ?string $title = 'General';
}

#[AsLiveComponent]
final class ProjectMembers extends ProjectSettingsPage
{
    protected static ?string $title = 'Members';
}

return ProjectGeneral::class;

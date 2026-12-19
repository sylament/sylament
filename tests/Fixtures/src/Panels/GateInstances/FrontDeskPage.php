<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An open page whose band lists itself and the {@see StaffRoomPage}.
 */
#[AsLiveComponent]
final class FrontDeskPage extends Page
{
    protected static ?string $slug = 'front-desk';

    protected static ?string $navigationLabel = 'Front desk';

    protected static ?int $navigationSort = 1;

    public function getSubNavigation(): array
    {
        return $this->generateNavigationItems([self::class, StaffRoomPage::class]);
    }
}

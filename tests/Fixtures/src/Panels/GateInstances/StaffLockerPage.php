<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An open page whose sidebar item nests under the {@see StaffRoomPage}.
 */
#[AsLiveComponent]
final class StaffLockerPage extends Page
{
    protected static ?string $slug = 'staff-locker';

    protected static ?string $navigationLabel = 'Staff locker';

    protected static ?string $navigationParentItem = StaffRoomPage::class;
}

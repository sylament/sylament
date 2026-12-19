<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel open to every visitor under firewall `main`, whose pages, notebook record band and garden relation managers
 * ask gates their instances answer: the staff room and the staff rows only for `ROLE_ADMIN`, the notebook's notes page
 * for any article but a sealed one; and whose storeroom bins nest under its larders, each bin's page embedding its notes
 * manager.
 */
final class GateInstancesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('gate-instances')
            ->path('gate-instances')
            ->pages([FrontDeskPage::class, StaffRoomPage::class, StaffLockerPage::class])
            ->resources([NotebookResource::class, StaffGardenResource::class, StoreroomLarderResource::class, StoreroomBinResource::class]);
    }
}

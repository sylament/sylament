<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Panels\SylamentPanelsBundle;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * An application's own live component opted into the panel's live route, as one used in panel pages alone is: a count
 * its `increment` action raises.
 */
#[AsLiveComponent(name: 'Panels:TallyCounter', template: '@Fixtures/panels/tally-counter.html.twig', route: SylamentPanelsBundle::LIVE_ROUTE)]
final class TallyCounter
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $count = 0;

    #[LiveAction]
    public function increment(): void
    {
        $this->count++;
    }
}

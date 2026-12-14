<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Its `announce` action emits the `restocked` event to the page's live components and
 * dispatches the `sy:announced` browser event.
 */
#[AsLiveComponent(name: 'Actions:AnnouncingHost', template: '@Fixtures/actions/AnnouncingHost.html.twig')]
class AnnouncingHost
{
    use ComponentToolsTrait;
    use DefaultActionTrait;

    #[LiveAction]
    public function announce(): void
    {
        $this->emit('restocked', ['sku' => 'A1']);
        $this->dispatchBrowserEvent('sy:announced', ['sku' => 'A1']);
    }
}
